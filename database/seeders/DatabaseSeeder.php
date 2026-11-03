<?php

namespace Database\Seeders;

use App\Enums\AssistantAvailability;
use App\Enums\Language;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeLocation;
use App\Models\OfficeAssistantSetting;
use App\Models\QuickReply;
use App\Models\RequestCategory;
use App\Models\SupportedLanguage;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data matching the app's mock server, so the same phone numbers and
 * OTP (123456 in local) work against the real API.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['en', 'English', 'English'], ['bn', 'Bengali', 'বাংলা'], ['hi', 'Hindi', 'हिन्दी']] as $order => [$code, $name, $native]) {
            SupportedLanguage::query()->updateOrCreate(['code' => $code], ['name' => $name, 'native_name' => $native, 'sort_order' => $order + 1]);
        }

        $categories = [
            ['tea', 'Tea', 'চা', 'चाय'],
            ['coffee', 'Coffee', 'কফি', 'कॉफ़ी'],
            ['water', 'Drinking Water', 'পানীয় জল', 'पीने का पानी'],
            ['stationery', 'Stationery', 'স্টেশনারি', 'स्टेशनरी'],
            ['documents', 'Documents', 'নথিপত্র', 'दस्तावेज़'],
            ['cleaning', 'Cleaning', 'পরিষ্কার', 'सफ़ाई'],
            ['other', 'Other Assistance', 'অন্যান্য সাহায্য', 'अन्य सहायता'],
        ];
        foreach ($categories as $order => [$icon, $en, $bn, $hi]) {
            RequestCategory::query()->updateOrCreate(['icon_key' => $icon], ['name' => compact('en', 'bn', 'hi'), 'sort_order' => $order + 1, 'is_active' => true]);
        }
        // The one-tap bell (contract v3 §1); also inserted by a migration for the pilot server.
        RequestCategory::query()->updateOrCreate(['icon_key' => RequestCategory::CALL_ICON], [
            'name' => ['en' => 'Call to cabin', 'bn' => 'কেবিনে ডাকছেন', 'hi' => 'केबिन में बुला रहे हैं'],
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $replies = [
            ['on_my_way', 'On my way', 'আসছি', 'आ रहा हूँ'],
            ['five_minutes', 'Coming in 5 minutes', '৫ মিনিটে আসছি', '5 मिनट में आ रहा हूँ'],
            ['please_wait', 'Please wait a little', 'একটু অপেক্ষা করুন', 'थोड़ा इंतज़ार करें'],
            ['not_available', 'Item is not available right now', 'জিনিসটি এখন নেই', 'सामान अभी उपलब्ध नहीं है'],
            ['which_one', 'Which one do you need?', 'কোনটা লাগবে?', 'कौन सा चाहिए?'],
            ['delivered', 'Delivered, please check', 'দিয়ে দিয়েছি, দেখে নিন', 'दे दिया है, देख लीजिए'],
        ];
        foreach ($replies as $order => [$key, $en, $bn, $hi]) {
            QuickReply::query()->updateOrCreate(['key' => $key], ['text' => compact('en', 'bn', 'hi'), 'sort_order' => $order + 1, 'is_active' => true]);
        }

        $employees = [
            ['Akash Kumar', '9876543210', 'SB-1042', 'Senior Software Engineer', 'Engineering', '2', 'Meeting Room 3', 'en', true],
            ['Priya Sharma', '9876543211', 'SB-1017', 'Product Manager', 'Product', '3', 'Desk 14', 'en', true],
            ['Rohan Das', '9876543212', 'SB-1088', 'HR Executive', 'Human Resources', '1', 'Desk 7', 'hi', true],
            ['Neha Gupta', '9876543213', 'SB-1103', 'UI/UX Designer', 'Design', '2', 'Desk 21', 'en', true],
            ['Ananya Bose', '9876543214', 'SB-1120', 'QA Engineer', 'Engineering', null, null, 'bn', true],
            ['Vikram Singh', '9876543219', 'SB-0990', 'Accountant', 'Finance', '1', 'Desk 2', 'en', false],
        ];
        foreach ($employees as [$name, $phone, $code, $designation, $department, $floor, $room, $language, $active]) {
            User::query()->updateOrCreate(['phone' => $phone], [
                'name' => $name,
                'role' => UserRole::Employee,
                'employee_code' => $code,
                'designation_id' => Designation::query()->firstOrCreate(['name' => $designation])->id,
                'department_id' => Department::query()->firstOrCreate(['name' => $department])->id,
                'location_id' => $floor === null ? null : EmployeeLocation::query()->firstOrCreate(['floor' => $floor, 'room' => $room])->id,
                'preferred_language' => Language::from($language),
                'is_active' => $active,
            ]);
        }

        foreach ([['Rahul Mondal', '9000000001', 'bn', true], ['Suman Roy', '9000000002', 'hi', false]] as [$name, $phone, $language, $designated]) {
            $assistant = User::query()->updateOrCreate(['phone' => $phone], [
                'name' => $name,
                'role' => UserRole::OfficeAssistant,
                'preferred_language' => Language::from($language),
                'is_active' => true,
            ]);
            OfficeAssistantSetting::query()->updateOrCreate(['user_id' => $assistant->id], [
                'is_designated' => $designated,
                'availability' => AssistantAvailability::Available,
            ]);
        }

        User::query()->updateOrCreate(['phone' => '9000000009'], [
            'name' => 'Office Admin',
            'email' => 'admin@solutionbowl.com',
            'password' => 'password',
            'role' => UserRole::Admin,
            'preferred_language' => Language::English,
            'is_active' => true,
        ]);
    }
}
