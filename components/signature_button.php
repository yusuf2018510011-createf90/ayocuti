<!-- Signature Settings Quick Button -->
<!-- Add this button where you want the signature button to appear -->

<?php if (($user['role'] ?? '') == 'admin'): ?>
<div class="signature-quick-access mb-3">
    <a href="index.php?page=admin-settings" class="btn btn-primary w-100">
        <span class="material-symbols-outlined align-middle">signature</span>
        Signature Settings
    </a>
</div>
<?php endif; ?>

<style>
.signature-quick-access .btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    font-weight: 600;
    background: linear-gradient(135deg, #595cf3 0%, #4a4dcf 100%);
    border: none;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.signature-quick-access .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(89, 92, 243, 0.4);
}
</style>
