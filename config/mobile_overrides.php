/**
 * Mobile Responsive Overrides
 * Include file untuk optimalisasi mobile di setiap view
 */

/**
 * Add responsive styles for tables
 */
function addMobileTableStyles() {
    ?>
    <style>
    /* Force table responsive wrapper */
    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    /* Table font sizes for mobile */
    @media (max-width: 576px) {
        .table th, .table td {
            font-size: 11px !important;
            padding: 6px !important;
            white-space: nowrap;
        }
        
        .table thead th {
            font-size: 10px !important;
        }
    }
    
    @media (max-width: 991.98px) {
        .table th, .table td {
            font-size: 12px !important;
            padding: 8px !important;
        }
    }
    </style>
    <?php
}

/**
 * Add responsive styles for cards and stats
 */
function addMobileCardStyles() {
    ?>
    <style>
    /* Card responsive adjustments */
    @media (max-width: 576px) {
        .card-custom, .card-stat, .glass-panel {
            padding: 0.75rem !important;
            margin-bottom: 0.75rem !important;
        }
        
        .card-stat h3 {
            font-size: 18px !important;
        }
        
        .card-stat p {
            font-size: 11px !important;
        }
        
        .card-stat .material-symbols-outlined {
            font-size: 24px !important;
        }
    }
    
    @media (max-width: 991.98px) {
        .card-custom, .card-stat, .glass-panel {
            padding: 1rem !important;
        }
        
        /* Stack stats cards in 2 columns */
        .col-lg-3, .col-md-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }
    
    @media (max-width: 768px) {
        /* Stack stats cards in 1 column */
        .col-lg-3, .col-md-3 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    </style>
    <?php
}

/**
 * Add responsive styles for buttons and forms
 */
function addMobileFormStyles() {
    ?>
    <style>
    /* Button responsive */
    @media (max-width: 576px) {
        .btn, .btn-primary, .btn-secondary {
            min-height: 40px;
            padding: 8px 12px !important;
            font-size: 12px !important;
            width: 100%;
            margin-bottom: 0.5rem;
        }
        
        /* Except icon-only buttons */
        .btn-link, .btn.p-0, .btn.p-1, 
        .btn:has(.material-symbols-outlined):not(:has(span:not(.material-symbols-outlined))) {
            width: auto;
            margin-bottom: 0;
        }
        
        .btn-sm {
            min-height: 32px;
            padding: 4px 8px !important;
            font-size: 11px !important;
        }
        
        .btn-lg {
            min-height: 44px;
            padding: 10px 16px !important;
            font-size: 14px !important;
        }
        
        /* Button groups stack vertically */
        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .btn-group .btn {
            width: 100%;
            margin-bottom: 0;
        }
    }
    
    /* Form inputs responsive */
    @media (max-width: 576px) {
        .form-control, .form-control-custom, .form-select {
            min-height: 40px;
            padding: 8px 10px !important;
            font-size: 12px !important;
        }
        
        .form-label {
            font-size: 12px !important;
            margin-bottom: 0.375rem !important;
        }
        
        /* Input group */
        .input-group {
            flex-wrap: wrap;
        }
        
        .input-group .btn,
        .input-group .form-control {
            width: 100%;
        }
    }
    </style>
    <?php
}

/**
 * Add responsive styles for containers and layout
 */
function addMobileLayoutStyles() {
    ?>
    <style>
    /* Container padding */
    @media (max-width: 576px) {
        .container-fluid {
            padding-left: 8px !important;
            padding-right: 8px !important;
        }
        
        .px-4, .px-3, .px-2 {
            padding-left: 8px !important;
            padding-right: 8px !important;
        }
        
        .py-5, .py-4, .py-3 {
            padding-top: 1rem !important;
            padding-bottom: 1rem !important;
        }
        
        /* Page content */
        .page-content {
            padding-top: 1rem !important;
            padding-bottom: 1rem !important;
        }
        
        /* Gap adjustments */
        .gap-4, .gap-3 {
            gap: 0.5rem !important;
        }
        
        /* Flex wrap */
        .d-flex {
            flex-wrap: wrap;
        }
        
        .d-flex.gap-2, .d-flex.gap-3 {
            gap: 0.5rem !important;
        }
        
        /* Text alignment */
        .text-md-start, .text-lg-start {
            text-align: left !important;
        }
        
        /* Hide elements on mobile */
        .d-none-mobile {
            display: none !important;
        }
        
        /* Show only on mobile */
        .d-mobile-only {
            display: block !important;
        }
    }
    
    @media (min-width: 577px) and (max-width: 991.98px) {
        .container-fluid {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        
        .px-4, .px-3 {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
    }
    </style>
    <?php
}

/**
 * Add responsive styles for typography
 */
function addMobileTypographyStyles() {
    ?>
    <style>
    /* Headings responsive */
    @media (max-width: 576px) {
        h1, .h1 { font-size: 18px !important; line-height: 1.3 !important; }
        h2, .h2 { font-size: 16px !important; line-height: 1.3 !important; }
        h3, .h3 { font-size: 15px !important; line-height: 1.3 !important; }
        h4, .h4 { font-size: 14px !important; line-height: 1.4 !important; }
        h5, .h5 { font-size: 13px !important; line-height: 1.4 !important; }
        h6, .h6 { font-size: 12px !important; line-height: 1.4 !important; }
        
        p {
            font-size: 12px !important;
            line-height: 1.6 !important;
        }
        
        .fw-bold {
            font-weight: 600 !important;
        }
    }
    
    @media (max-width: 991.98px) {
        h1, .h1 { font-size: 20px !important; }
        h2, .h2 { font-size: 18px !important; }
        h3, .h3 { font-size: 16px !important; }
        h4, .h4 { font-size: 15px !important; }
    }
    
    /* Text truncation */
    .text-truncate-mobile {
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    @media (max-width: 576px) {
        .text-truncate-mobile {
            max-width: calc(100vw - 150px);
        }
    }
    </style>
    <?php
}

/**
 * Add responsive styles for modals
 */
function addMobileModalStyles() {
    ?>
    <style>
    @media (max-width: 576px) {
        .modal-dialog {
            margin: 0;
            max-width: 100vw;
            height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .modal-content {
            border-radius: 0;
            max-height: 100vh;
            width: 100vw;
        }
        
        .modal-header,
        .modal-body,
        .modal-footer {
            padding: 0.75rem;
        }
        
        .modal-title {
            font-size: 16px !important;
        }
        
        .modal-header .btn-close {
            padding: 0.5rem !important;
        }
    }
    </style>
    <?php
}

/**
 * Add all mobile styles at once
 */
function addAllMobileStyles() {
    addMobileTableStyles();
    addMobileCardStyles();
    addMobileFormStyles();
    addMobileLayoutStyles();
    addMobileTypographyStyles();
    addMobileModalStyles();
}

// Auto-include all styles
addAllMobileStyles();
