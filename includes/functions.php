<?php
// ONLY functions that are NOT in session.php go here

function getItemStatusBadge($status) {
    switch($status) {
        case 'available':
            return '<span class="badge badge-available">Available</span>';
        case 'rented':
            return '<span class="badge badge-rented">Rented</span>';
        case 'damaged':
            return '<span class="badge badge-damaged">Damaged</span>';
        default:
            return '<span class="badge">' . htmlspecialchars($status) . '</span>';
    }
}

function getRentalStatusBadge($status) {
    switch($status) {
        case 'pending':
            return '<span class="badge badge-pending">Pending</span>';
        case 'approved':
            return '<span class="badge badge-approved">Approved</span>';
        case 'pending_return':
            return '<span class="badge badge-pending-return">Pending Return</span>';
        case 'returned':
            return '<span class="badge badge-returned">Returned</span>';
        default:
            return '<span class="badge">' . htmlspecialchars($status) . '</span>';
    }
}

function getPenaltyStatusBadge($paid) {
    if ($paid === 'yes' || $paid === 'Yes') {
        return '<span class="badge badge-approved">Paid</span>';
    } else {
        return '<span class="badge badge-damaged">Unpaid</span>';
    }
}

function getCategoryBadge($category) {
    $colors = [
        'Apparel' => '#8B5CF6',
        'Electronics' => '#3B82F6',
        'Board and Card Games' => '#10B981',
        'Sports Equipment' => '#F59E0B',
        'Others' => '#6B7280'
    ];
    $color = $colors[$category] ?? '#6B7280';
    return '<span class="badge" style="background: ' . $color . '20; color: ' . $color . '; padding: 4px 8px;">' . htmlspecialchars($category) . '</span>';
}
?>