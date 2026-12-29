<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\StaffUser;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        StaffUser::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'CBT Administrator',
                'password' => Hash::make('ChangeMe!2026'),
                'role' => 'admin',
                'title' => 'Administrator',
                'must_change_password' => true,
                'is_active' => true,
            ]
        );
        User::updateOrCreate(
            ['email' => 'admin@enviableheritage.edu.ng'],
            ['name' => 'Website Administrator', 'password' => Hash::make('ChangeMe!2026')]
        );

        $settings = [
            'school_name' => 'Enviable Heritage College',
            'motto' => 'Knowledge, Character and Excellence',
            'address' => 'Enviable Heritage College',
            'phone' => '',
            'email' => '',
            'facebook_url' => '',
            'instagram_url' => '',
            'twitter_url' => '',
            'youtube_url' => '',
            'proprietors_speech' => 'Welcome to Enviable Heritage College, a community committed to developing knowledgeable, disciplined and confident learners.',
            'primary_color' => '#87CEEB',
            'secondary_color' => '#1D77B7',
            'logo' => '/images/enviable-heritage-logo.jfif',
            'week_at_enviable' => json_encode([
                'mon' => ['day' => 'Monday', 'activity' => 'Assembly and Leadership'],
                'tue' => ['day' => 'Tuesday', 'activity' => 'Academic Studies'],
                'wed' => ['day' => 'Wednesday', 'activity' => 'Clubs and Societies'],
                'thu' => ['day' => 'Thursday', 'activity' => 'Sports and Activities'],
                'fri' => ['day' => 'Friday', 'activity' => 'Community and Reflection'],
            ]),
        ];
        foreach ($settings as $key => $value) {
            SchoolSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
