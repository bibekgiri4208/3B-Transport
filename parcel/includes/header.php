<?php
// Common header that can be included across all pages
function getHeader($title = 'Parcel Delivery System', $role = 'guest')
{
    $role_colors = [
        'admin' => 'red',
        'rider' => 'green',
        'customer' => 'blue',
        'guest' => 'gray'
    ];

    $color = $role_colors[$role] ?? 'gray';

    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <link href="/assets/css/style.css" rel="stylesheet">
        <script src="/assets/js/main.js"></script>
    </head>
    <body class="bg-gray-50">
        <!-- Navigation -->
        <nav class="bg-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between items-center py-4">
                    <div class="flex items-center">
                        <i class="fas fa-shipping-fast text-2xl text-' . $color . '-600 mr-2"></i>
                        <span class="text-xl font-bold text-gray-800">ParcelExpress' .
        ($role != 'guest' ? ' ' . ucfirst($role) : '') . '</span>
                    </div>
                    <div class="flex items-center space-x-4">';
}

function getFooter()
{
    return '
                    </div>
                </div>
            </div>
        </nav>
    </body>
    </html>';
}

function getSidebar($role, $currentPage = 'dashboard')
{
    $menu_items = [
        'admin' => [
            'dashboard' => ['Dashboard', 'fas fa-tachometer-alt'],
            'users' => ['Manage Users', 'fas fa-users'],
            'parcels' => ['All Parcels', 'fas fa-boxes'],
            'settings' => ['Settings', 'fas fa-cogs']
        ],
        'rider' => [
            'dashboard' => ['Dashboard', 'fas fa-tachometer-alt'],
            'deliveries' => ['My Deliveries', 'fas fa-list-alt'],
            'earnings' => ['Earnings', 'fas fa-money-bill-wave'],
            'profile' => ['Profile', 'fas fa-user']
        ],
        'customer' => [
            'dashboard' => ['Dashboard', 'fas fa-tachometer-alt'],
            'create_parcel' => ['New Delivery', 'fas fa-plus-circle'],
            'track' => ['Track Parcel', 'fas fa-map-marker-alt'],
            'history' => ['Delivery History', 'fas fa-history'],
            'profile' => ['Profile', 'fas fa-user']
        ]
    ];

    $items = $menu_items[$role] ?? [];
    $color = $role == 'admin' ? 'red' : ($role == 'rider' ? 'green' : 'blue');

    $sidebar = '
    <div class="w-64 bg-white shadow-lg min-h-screen">
        <nav class="mt-6">';

    foreach ($items as $page => $info) {
        $isActive = $currentPage == $page;
        $activeClass = $isActive ? "text-{$color}-700 bg-{$color}-100 border-r-4 border-{$color}-500" : "text-gray-600 hover:bg-gray-100";

        $sidebar .= '
            <a href="' . $page . '.php" class="flex items-center px-6 py-3 ' . $activeClass . '">
                <i class="' . $info[1] . ' mr-3"></i>
                ' . $info[0] . '
            </a>';
    }

    $sidebar .= '
        </nav>
    </div>';

    return $sidebar;
}
