<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Roles
        $adminRole = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'permissions' => ['*'],
        ]);

        $techRole = Role::create([
            'name' => 'technician',
            'display_name' => 'IT Technician',
            'permissions' => ['tickets.view', 'tickets.update', 'tickets.assign', 'comments.create'],
        ]);

        $requesterRole = Role::create([
            'name' => 'requester',
            'display_name' => 'Requester',
            'permissions' => ['tickets.create', 'tickets.view_own', 'comments.create'],
        ]);

        // 2. Seed Users
        $admin = User::create([
            'role_id' => $adminRole->id,
            'name' => 'System Admin',
            'email' => 'admin@helpdesk.local',
            'password' => Hash::make('password'),
            'department' => 'IT Infrastructure',
            'phone' => '+1-555-0100',
            'is_active' => true,
        ]);

        $tech = User::create([
            'role_id' => $techRole->id,
            'name' => 'Alex Rivera',
            'email' => 'tech@helpdesk.local',
            'password' => Hash::make('password'),
            'department' => 'IT Support Desk',
            'phone' => '+1-555-0101',
            'is_active' => true,
        ]);

        $requester = User::create([
            'role_id' => $requesterRole->id,
            'name' => 'Jordan Lee',
            'email' => 'user@helpdesk.local',
            'password' => Hash::make('password'),
            'department' => 'Finance',
            'phone' => '+1-555-0102',
            'is_active' => true,
        ]);

        // 3. Seed IT Categories
        $categories = [
            ['name' => 'Hardware', 'description' => 'Laptops, monitors, printers, peripherals', 'color' => '#007bff'],
            ['name' => 'Software', 'description' => 'OS issues, application installs, licensing', 'color' => '#6610f2'],
            ['name' => 'Network & VPN', 'description' => 'Wi-Fi, Ethernet, VPN connectivity, firewall', 'color' => '#17a2b8'],
            ['name' => 'Account & Access', 'description' => 'Password resets, SSO, permissions, MFA', 'color' => '#fd7e14'],
            ['name' => 'Email & Collaboration', 'description' => 'Outlook, Teams, Slack, calendar sync', 'color' => '#28a745'],
        ];

        $createdCategories = collect($categories)->map(fn ($cat) => Category::create($cat));

        // 4. Seed Sample Tickets for Dashboard Charts & Tables
        $ticket1 = Ticket::create([
            'user_id' => $requester->id,
            'assigned_to' => $tech->id,
            'category_id' => $createdCategories[2]->id, // Network & VPN
            'title' => 'VPN disconnects every 15 minutes on remote Wi-Fi',
            'description' => 'Cisco AnyConnect drops connection repeatedly while working from home.',
            'priority' => 'high',
            'status' => 'in_progress',
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $requester->id,
            'action' => 'created',
            'description' => 'Ticket created by Jordan Lee',
        ]);

        TicketComment::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $tech->id,
            'comment' => 'Investigating VPN gateway timeout logs and pushing updated client profile.',
            'is_internal' => false,
        ]);

        $ticket2 = Ticket::create([
            'user_id' => $requester->id,
            'assigned_to' => $tech->id,
            'category_id' => $createdCategories[3]->id, // Account & Access
            'title' => 'Reset MFA token after phone upgrade',
            'description' => 'Need Microsoft Authenticator re-enrolled on my new device.',
            'priority' => 'urgent',
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket2->id,
            'user_id' => $requester->id,
            'action' => 'created',
            'description' => 'Ticket created by Jordan Lee',
        ]);

        $ticket3 = Ticket::create([
            'user_id' => $requester->id,
            'assigned_to' => null,
            'category_id' => $createdCategories[0]->id, // Hardware
            'title' => 'External monitor flickering via USB-C dock',
            'description' => 'Secondary Dell 27" monitor goes black intermittently when connected to dock.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket3->id,
            'user_id' => $requester->id,
            'action' => 'created',
            'description' => 'Ticket created by Jordan Lee',
        ]);
    }
}