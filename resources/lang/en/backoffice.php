<?php

return [
    // Dashboard
    'dashboard_title' => 'Dashboard',
    'dashboard_subtitle' => 'Recent performance and next events, at a glance.',
    'last_30_days' => 'Last 30 days',

    // Stats
    'stats_title' => 'Stats',
    'all_events' => 'All Events',
    'filter_label_legal_entities' => 'Legal Entities',
    'filter_label_events' => 'Events',
    'filter_label_date_range' => 'Date Range',

    // Stats Subheading
    'stats_subheading_intro' => 'Based on orders for',
    'stats_subheading_all_legal_entities' => 'all :count legal entities',
    'stats_subheading_1_legal_entity' => '1 legal entity',
    'stats_subheading_n_legal_entities' => ':count legal entities',
    'stats_subheading_all_events' => 'all events',
    'stats_subheading_1_event' => '1 event',
    'stats_subheading_n_events' => ':count events',
    'tickets_sold_over_time' => 'Tickets Sold Over Time',
    'tickets_sold_by_event' => 'Tickets Sold by Event',
    'tickets_sold_by_category' => 'Tickets Sold by Category',
    'tickets_sold_by_payment_method' => 'Tickets Sold by Payment Method',
    'tickets_sold_by_venue' => 'Tickets Sold by Venue',
    'tickets_sold_by_day_time' => 'Tickets Sold by Day & Time',

    // Widgets
    'visitors' => 'Visitors',
    'orders' => 'Orders',
    'tickets_sold' => 'Tickets Sold',
    'revenue' => 'Revenue',
    'upcoming_events_seats' => 'Upcoming Events Seats',
    'including_tax_and_fees' => 'Including tax and fees.',

    // Date Range Picker
    'last_24h' => 'Last 24h',
    'previous_24h' => 'previous 24h',
    'today' => 'Today',
    'yesterday' => 'Yesterday',
    'last_7_days' => 'Last 7 days',
    'previous_7_days' => 'previous 7 days',
    'last_30_days' => 'Last 30 days',
    'previous_30_days' => 'previous 30 days',
    'this_month' => 'This month',
    'last_month' => 'Last month',
    'this_week' => 'This week',
    'last_week' => 'Last week',

    // Widget Comparison
    'compared_to' => 'compared to',
    'order' => 'order',
    'orders' => 'orders',
    'ticket' => 'ticket',
    'tickets' => 'tickets',

    // Check In
    'access_expires_in' => 'Your access expires in :time',
    'invite' => [
        'invite_qr_code' => 'Invite temporary hosts',
        'invite_description' => 'Invite other people to help with the check-in process. Have them scan this QR Host Invitation, or send them a message with the link.',
        'generate_invite' => 'Generate Invitation',
        'copy_invitation_url' => 'Copy link',
        'share_qr_code' => 'Share QR Code',
        'share_description' => 'You are invited to act as a host for :app_name. Start scanning tickets by scanning this QR Code.',
        'sharing_not_supported' => 'Sharing not supported on this browser.',
        'valid_for_hours' => 'Valid for (hours)',
        'validation' => [
            'required' => 'This field is required.',
            'integer' => 'Please enter a valid number.',
            'min' => 'Minimum 1 hour.',
            'max' => 'Maximum 999 hours.',
        ],
    ],

    // Profile Switching
    'profile_no_access_to_previous_page' => 'The selected profile does not have access to the previous page.',

    // Orders
    'quick_add_order' => 'Quick Add',
    'save_and_checkin_tickets' => 'Save & Check In Tickets',
    'tickets_checked_in' => ':count ticket checked in|:count tickets checked in',
    'quick_add_order_title' => 'Quick add order',
    'quick_add_select_event' => 'Select an event',
    'quick_add_no_event' => 'Pick an event to start adding tickets.',
    'quick_add_tickets_count' => ':count / :max tickets',
    'quick_add_price_per_ticket' => 'Price per ticket',
    'quick_add_line_total' => 'Line total',
    'quick_add_sold_out' => 'Sold out',
    'quick_add_available' => ':count available',
    'quick_add_all_free' => 'All tickets free (invitations)',
    'quick_add_cash_hint' => 'Cash payments carry no processing fee.',
    'quick_add_email_hint' => 'The order confirmation and the tickets are sent to this address. Leave it empty to receive them yourself at :email.',
    'quick_add_order_created_notice' => 'Order :hash was created.',
    'quick_add_view_order' => 'View order',
    'quick_add_select_multiple' => 'Select multiple seats',
    'quick_add_no_seatmap' => 'This event has no seatmap yet, so seats cannot be picked.',
    'quick_add_remove' => 'Remove',
    'quick_add_timeslot' => 'Timeslot',
    'quick_add_select_multiple_hint' => 'Drag on the map to select several seats at once. Turn it off to pan and zoom.',

    'view_all_should_link_to_hint' => '"View all" button in categories section should link to',
    'show_upcoming_events_in' => 'Show Upcoming Events in',

    'confirm_change_block_type' => 'Changing the block type will clear its current content. Continue?',
    'delete_block' => 'Delete content block',
    'confirm_delete_block' => 'Are you sure you want to delete this content block?',
    'map_search_placeholder' => 'Search for a place or address',
    'map_locate' => 'Locate me',

    // Places block
    'places_empty' => 'Search for a place or click the map to add places to this list.',
    'places_name' => 'Place name',
    'places_note' => 'Note (optional)',
    'places_remove' => 'Remove place',
    'places_move_up' => 'Move up',
    'places_move_down' => 'Move down',
    'places_focus' => 'Show this place on the map',
    'image_aspect_ratio' => 'Aspect ratio',
    'image_rotate_left' => 'Rotate left',
    'image_rotate_right' => 'Rotate right',
    'image_crop_confirm' => 'Crop & add',
    'image_crop_skip' => 'Skip',
    'image_crop_remaining' => 'Images left:',
    'image_crop_upload_failed' => 'The image could not be uploaded. Please try again.',
    'image_aspect_ratio_choose' => 'Choose aspect ratio',
    'image_aspect_ratio_locked' => 'Remove all images to change the ratio.',
    'image_aspect_ratio_required' => 'Choose the block aspect ratio before adding images.',
];
