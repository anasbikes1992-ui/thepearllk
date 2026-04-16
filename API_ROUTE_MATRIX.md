# API Route Matrix (Provider/Admin)

## Provider Routes

1. `GET /api/v1/provider/listings`
2. `POST /api/v1/provider/listings`
3. `GET /api/v1/provider/listings/{id}`
4. `PUT /api/v1/provider/listings/{id}`
5. `DELETE /api/v1/provider/listings/{id}`
6. `GET /api/v1/provider/listings/{id}/statistics`
7. `GET /api/v1/provider/bookings`
8. `GET /api/v1/provider/bookings/{id}`
9. `POST /api/v1/provider/bookings/{id}/accept`
10. `POST /api/v1/provider/bookings/{id}/reject`
11. `POST /api/v1/provider/bookings/{id}/complete`
12. `GET /api/v1/provider/bookings/calendar`
13. `GET /api/v1/provider/earnings`
14. `GET /api/v1/provider/earnings/transactions`
15. `GET /api/v1/provider/earnings/payouts`
16. `POST /api/v1/provider/earnings/request-payout`
17. `GET /api/v1/provider/earnings/analytics`
18. `GET /api/v1/provider/dashboard`
19. `GET /api/v1/provider/dashboard/recent-bookings`
20. `GET /api/v1/provider/dashboard/recent-reviews`
21. `GET /api/v1/provider/dashboard/performance`
22. `GET /api/v1/provider/dashboard/charts/earnings`
23. `GET /api/v1/provider/reviews`
24. `GET /api/v1/provider/reviews/{id}`
25. `POST /api/v1/provider/reviews/{id}/respond`
26. `GET /api/v1/provider/reviews/statistics`

## Admin Routes

1. `GET /api/v1/admin/users`
2. `GET /api/v1/admin/users/{id}`
3. `PUT /api/v1/admin/users/{id}`
4. `POST /api/v1/admin/users/{id}/suspend`
5. `POST /api/v1/admin/users/{id}/unsuspend`
6. `POST /api/v1/admin/users/{id}/ban`
7. `POST /api/v1/admin/users/{id}/verify-email`
8. `DELETE /api/v1/admin/users/{id}`
9. `GET /api/v1/admin/listings`
10. `GET /api/v1/admin/listings/{id}`
11. `POST /api/v1/admin/listings/{id}/approve`
12. `POST /api/v1/admin/listings/{id}/reject`
13. `POST /api/v1/admin/listings/{id}/suspend`
14. `POST /api/v1/admin/listings/{id}/reactivate`
15. `DELETE /api/v1/admin/listings/{id}`
16. `GET /api/v1/admin/bookings`
17. `GET /api/v1/admin/bookings/{id}`
18. `POST /api/v1/admin/bookings/{id}/cancel`
19. `POST /api/v1/admin/bookings/{id}/resolve-dispute`
20. `GET /api/v1/admin/bookings/statistics`
21. `GET /api/v1/admin/reviews`
22. `GET /api/v1/admin/reviews/{id}`
23. `POST /api/v1/admin/reviews/{id}/flag`
24. `POST /api/v1/admin/reviews/{id}/unflag`
25. `DELETE /api/v1/admin/reviews/{id}`
26. `GET /api/v1/admin/reviews/statistics`
27. `GET /api/v1/admin/payouts`
28. `GET /api/v1/admin/payouts/{id}`
29. `POST /api/v1/admin/payouts/{id}/approve`
30. `POST /api/v1/admin/payouts/{id}/reject`
31. `POST /api/v1/admin/payouts/{id}/process`
32. `POST /api/v1/admin/payouts/{id}/complete`
33. `GET /api/v1/admin/payouts/statistics`
34. `GET /api/v1/admin/analytics/overview`
35. `GET /api/v1/admin/analytics/revenue`
36. `GET /api/v1/admin/analytics/users`
37. `GET /api/v1/admin/analytics/bookings`
38. `GET /api/v1/admin/analytics/export`
39. `GET /api/v1/admin/settings`
40. `GET /api/v1/admin/settings/{key}`
41. `PUT /api/v1/admin/settings`
42. `POST /api/v1/admin/settings/reset`

## Guarding

1. Provider routes are protected by `auth:sanctum` + `can:provider-access`.
2. Admin routes are protected by `auth:sanctum` + `can:admin-access`.
3. Route guard assertions are automated by `scripts/verify-rbac.ps1`.
