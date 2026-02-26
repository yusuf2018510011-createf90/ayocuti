/**
 * Cutiku Mobile Responsive Helpers
 * Include file untuk menambahkan responsive wrappers ke tabel dan elemen lainnya
 */

/**
 * Add table-responsive wrapper to all tables in content
 */
function wrapTablesResponsive() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Wrap all tables with table-responsive
        document.querySelectorAll('table:not(.table-responsive-wrapper)').forEach(function(table) {
            if (!table.parentElement.classList.contains('table-responsive')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'table-responsive';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
                table.classList.add('table-responsive-wrapper');
            }
        });

        // Add touch-friendly classes to buttons
        document.querySelectorAll('.btn').forEach(function(btn) {
            if (!btn.classList.contains('btn-sm') && !btn.classList.contains('btn-lg')) {
                btn.classList.add('tap-target');
            }
        });

        // Stack cards on mobile
        document.querySelectorAll('.row.g-4, .row.g-3').forEach(function(row) {
            row.classList.add('g-md-4', 'g-md-3');
        });
    });
    </script>
    <?php
}

/**
 * Get responsive column classes for stats cards
 */
function getStatsColClass($index = 0) {
    // Stack on mobile, 2 columns on tablet, 4 on desktop
    return 'col-12 col-sm-6 col-lg-3';
}

/**
 * Get responsive column classes for half-width cards
 */
function getHalfColClass() {
    return 'col-12 col-md-6';
}

/**
 * Get full width on mobile, half on tablet+
 */
function getFullMobileHalfDesktopClass() {
    return 'col-12 col-md-6 col-lg-4';
}

/**
 * Truncate text for mobile display
 */
function truncateText($text, $length = 50) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

/**
 * Check if device is mobile (server-side detection)
 */
function isMobile() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i", $_SERVER["HTTP_USER_AGENT"] ?? "");
}

// Auto-initialize on include
wrapTablesResponsive();
