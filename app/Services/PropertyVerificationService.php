<?php

namespace App\Services;

use App\Models\PropertyListing;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PropertyVerificationService
{
    private const MAX_PRICE_DEVIATION = 2.0; // 200% of average
    private const MIN_PRICE_DEVIATION = 0.5; // 50% of average
    private const SIMILARITY_THRESHOLD = 0.90; // 90% similarity for duplicate detection

    public function verifyOwnershipDeed(PropertyListing $property, string $documentPath): array
    {
        try {
            // In production, use AWS Textract for OCR
            // For now, return mock verification
            $ocrData = $this->performOCR($documentPath);

            // Extract owner information
            $extractedOwner = $ocrData['owner_name'] ?? null;
            $extractedTitleNumber = $ocrData['title_number'] ?? null;
            $extractedAddress = $ocrData['property_address'] ?? null;

            // Cross-reference with listing owner
            $owner = $property->owner;
            $ownerNameMatch = $this->compareNames($extractedOwner, $owner->name);

            // Verify with government registry (if available)
            $governmentCheck = $this->checkGovernmentRegistry($extractedTitleNumber);

            $verified = $ownerNameMatch && $governmentCheck['valid'];

            if (!$verified) {
                Log::warning('Ownership verification failed', [
                    'property_id' => $property->id,
                    'extracted_owner' => $extractedOwner,
                    'listed_owner' => $owner->name,
                    'name_match' => $ownerNameMatch,
                    'government_check' => $governmentCheck,
                ]);
            }

            return [
                'verified' => $verified,
                'extracted_data' => [
                    'owner_name' => $extractedOwner,
                    'title_number' => $extractedTitleNumber,
                    'address' => $extractedAddress,
                ],
                'checks' => [
                    'name_match' => $ownerNameMatch,
                    'government_registry' => $governmentCheck,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Ownership deed verification failed', [
                'property_id' => $property->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'verified' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function validateKYC(PropertyListing $property): array
    {
        $owner = $property->owner;

        // Check if owner has approved KYC
        $kycVerified = $owner->kyc_status === 'approved' && $owner->kyc_verified_at !== null;

        if (!$kycVerified) {
            return [
                'valid' => false,
                'message' => 'Property owner KYC not verified',
                'kyc_status' => $owner->kyc_status,
            ];
        }

        return [
            'valid' => true,
            'verified_at' => $owner->kyc_verified_at,
        ];
    }

    public function geocodeAddress(PropertyListing $property): array
    {
        try {
            // Use Google Maps Geocoding API
            $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
                'address' => $property->address,
                'key' => config('services.google_maps.api_key'),
            ]);

            if (!$response->successful()) {
                throw new \Exception('Geocoding API failed');
            }

            $data = $response->json();

            if ($data['status'] !== 'OK' || empty($data['results'])) {
                return [
                    'success' => false,
                    'message' => 'Address not found',
                ];
            }

            $location = $data['results'][0]['geometry']['location'];
            $formattedAddress = $data['results'][0]['formatted_address'];

            // Update property with geocoded location
            $property->update([
                'latitude' => $location['lat'],
                'longitude' => $location['lng'],
                'formatted_address' => $formattedAddress,
            ]);

            Log::info('Property geocoded', [
                'property_id' => $property->id,
                'lat' => $location['lat'],
                'lng' => $location['lng'],
            ]);

            return [
                'success' => true,
                'latitude' => $location['lat'],
                'longitude' => $location['lng'],
                'formatted_address' => $formattedAddress,
            ];
        } catch (\Exception $e) {
            Log::error('Geocoding failed', [
                'property_id' => $property->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function checkPriceReasonability(PropertyListing $property): array
    {
        try {
            // Find similar properties within 5km
            $similarProperties = PropertyListing::query()
                ->where('id', '!=', $property->id)
                ->where('status', 'active')
                ->whereRaw(
                    "ST_DWithin(location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)::integer = 1",
                    [$property->longitude, $property->latitude, 5000]
                )
                ->whereBetween('bedrooms', [$property->bedrooms - 1, $property->bedrooms + 1])
                ->whereBetween('bathrooms', [$property->bathrooms - 1, $property->bathrooms + 1])
                ->get();

            if ($similarProperties->isEmpty()) {
                return [
                    'reasonable' => true,
                    'message' => 'No comparable properties found',
                ];
            }

            // Calculate average price per sqft
            $avgPricePerSqft = $similarProperties->avg('price_per_sqft');
            $propertyPricePerSqft = $property->price / $property->land_size;

            $ratio = $propertyPricePerSqft / $avgPricePerSqft;

            $reasonable = $ratio >= self::MIN_PRICE_DEVIATION && $ratio <= self::MAX_PRICE_DEVIATION;

            if (!$reasonable) {
                Log::warning('Price outlier detected', [
                    'property_id' => $property->id,
                    'price_per_sqft' => $propertyPricePerSqft,
                    'avg_price_per_sqft' => $avgPricePerSqft,
                    'ratio' => $ratio,
                ]);
            }

            return [
                'reasonable' => $reasonable,
                'property_price_per_sqft' => round($propertyPricePerSqft, 2),
                'average_price_per_sqft' => round($avgPricePerSqft, 2),
                'deviation_ratio' => round($ratio, 2),
                'comparable_properties' => $similarProperties->count(),
            ];
        } catch (\Exception $e) {
            Log::error('Price check failed', [
                'property_id' => $property->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'reasonable' => true,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function detectDuplicateListing(PropertyListing $property): array
    {
        try {
            // Check for exact address match
            $addressDuplicates = PropertyListing::query()
                ->where('id', '!=', $property->id)
                ->where('address', $property->address)
                ->where('status', 'active')
                ->exists();

            if ($addressDuplicates) {
                return [
                    'duplicate' => true,
                    'reason' => 'Exact address match found',
                ];
            }

            // Check for image similarity (perceptual hashing)
            $potentialDuplicates = PropertyListing::query()
                ->where('id', '!=', $property->id)
                ->where('status', 'active')
                ->whereNotNull('photos')
                ->get();

            foreach ($potentialDuplicates as $candidate) {
                $similarity = $this->compareImages($property->photos, $candidate->photos);

                if ($similarity > self::SIMILARITY_THRESHOLD) {
                    Log::warning('Duplicate listing detected via image', [
                        'property_id' => $property->id,
                        'candidate_id' => $candidate->id,
                        'similarity' => $similarity,
                    ]);

                    return [
                        'duplicate' => true,
                        'reason' => 'Similar images found',
                        'candidate_id' => $candidate->id,
                        'similarity' => $similarity,
                    ];
                }
            }

            return [
                'duplicate' => false,
            ];
        } catch (\Exception $e) {
            Log::error('Duplicate detection failed', [
                'property_id' => $property->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'duplicate' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function performOCR(string $documentPath): array
    {
        // In production, integrate with AWS Textract
        // For now, return mock data
        return [
            'owner_name' => 'Sample Owner',
            'title_number' => 'TN123456',
            'property_address' => 'Sample Address, Colombo',
        ];
    }

    private function checkGovernmentRegistry(string $titleNumber): array
    {
        // In production, integrate with Sri Lanka Land Registry API if available
        // For now, return mock validation
        return [
            'valid' => true,
            'registered_owner' => 'Sample Owner',
        ];
    }

    private function compareNames(string $name1, string $name2): bool
    {
        // Simple name comparison (case-insensitive)
        // In production, use more sophisticated fuzzy matching
        $name1 = strtolower(trim($name1));
        $name2 = strtolower(trim($name2));

        return $name1 === $name2;
    }

    private function compareImages(array $photos1, array $photos2): float
    {
        // In production, use perceptual hashing (pHash) algorithm
        // For now, return mock similarity score
        return 0.5; // 50% similarity
    }
}
