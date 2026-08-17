<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Models\TestPrice;
use App\Models\Test;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedNotificationTemplates();
        $this->seedTestPrices();
    }

    private function seedNotificationTemplates(): void
    {
        $templates = [
            [
                'code'    => 'order_created',
                'name'    => 'Lab Order Created',
                'subject' => 'New Lab Order #{order_id} Created',
                'body'    => 'Lab order #{order_id} has been created for patient {patient_name}. Tests: {test_names}.',
            ],
            [
                'code'    => 'report_ready',
                'name'    => 'Report Ready',
                'subject' => 'Report Ready for Order #{order_id}',
                'body'    => 'The report for order #{order_id} (Patient: {patient_name}) is now ready. Please review and release.',
            ],
            [
                'code'    => 'report_released',
                'name'    => 'Report Released',
                'subject' => 'Report Released – Order #{order_id}',
                'body'    => 'The final report for order #{order_id} has been verified and released by {pathologist_name}.',
            ],
            [
                'code'    => 'payment_received',
                'name'    => 'Payment Received',
                'subject' => 'Payment Received – Invoice #{invoice_id}',
                'body'    => 'Payment of ₹{amount} received for invoice #{invoice_id} (Patient: {patient_name}).',
            ],
            [
                'code'    => 'refund_approved',
                'name'    => 'Refund Approved',
                'subject' => 'Refund Approved – ₹{amount}',
                'body'    => 'A refund of ₹{amount} has been approved for patient {patient_name} against invoice #{invoice_id}.',
            ],
            [
                'code'    => 'leave_applied',
                'name'    => 'Leave Application Submitted',
                'subject' => 'Leave Application from {employee_name}',
                'body'    => '{employee_name} has applied for {leave_type} from {from_date} to {to_date}. Please review.',
            ],
            [
                'code'    => 'leave_approved',
                'name'    => 'Leave Approved',
                'subject' => 'Your Leave has been Approved',
                'body'    => 'Your {leave_type} from {from_date} to {to_date} has been approved by {approved_by}.',
            ],
            [
                'code'    => 'leave_rejected',
                'name'    => 'Leave Rejected',
                'subject' => 'Your Leave Application was Rejected',
                'body'    => 'Your {leave_type} from {from_date} to {to_date} has been rejected. Reason: {reason}.',
            ],
            [
                'code'    => 'low_stock',
                'name'    => 'Low Stock Alert',
                'subject' => 'Low Stock Alert – {item_name}',
                'body'    => 'Inventory item "{item_name}" is running low. Current stock: {current_stock} {unit}. Please reorder.',
            ],
            [
                'code'    => 'result_entered',
                'name'    => 'Result Entered',
                'subject' => 'Result Entered for Order #{order_id}',
                'body'    => 'Results have been entered for order #{order_id} by technician {technician_name}. Pending verification.',
            ],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::firstOrCreate(
                ['code' => $template['code']],
                $template
            );
        }
    }

    private function seedTestPrices(): void
    {
        $tests = Test::all();

        if ($tests->isEmpty()) {
            return;
        }

        foreach ($tests as $test) {
            TestPrice::firstOrCreate(
                [
                    'test_id'    => $test->id,
                    'is_current' => true,
                ],
                [
                    'price'          => $test->price ?? 0,
                    'effective_from' => now()->toDateString(),
                    'is_current'     => true,
                ]
            );
        }
    }
}
