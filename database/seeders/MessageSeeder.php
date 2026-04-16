<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Conversation;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $conversations = Conversation::all();
        
        if ($conversations->isEmpty()) {
            $this->command->warn('No conversations found. Create conversations first.');
            return;
        }

        foreach ($conversations as $conversation) {
            // Each conversation gets 3-10 messages
            $messageCount = rand(3, 10);
            
            for ($i = 0; $i < $messageCount; $i++) {
                // Alternate between sender and receiver
                $senderId = ($i % 2 === 0) ? $conversation->sender_id : $conversation->receiver_id;
                
                // Last message is more likely to be unread
                $isLastMessage = ($i === $messageCount - 1);
                
                if ($isLastMessage && rand(1, 100) <= 40) {
                    Message::factory()->unread()->create([
                        'conversation_id' => $conversation->id,
                        'sender_id' => $senderId,
                    ]);
                } else {
                    Message::factory()->read()->create([
                        'conversation_id' => $conversation->id,
                        'sender_id' => $senderId,
                    ]);
                }
            }

            // Update conversation's last_message_at
            $lastMessage = $conversation->messages()->latest()->first();
            if ($lastMessage) {
                $conversation->update([
                    'last_message_at' => $lastMessage->created_at,
                ]);
            }
        }
    }
}
