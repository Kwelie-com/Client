<?php
require_once(PUBLIC_PATH . 'components/form_component.php');
?>
<h2>Client Module Deactivation Options</h2>
<p style="color:red; font-weight:bold;">WARNING: Deactivating this module will remove its menu items and roles. Please choose what to do with the module's data and layouts.</p>
<form id="dynamic-deinit-form">
    <div style="margin-bottom: 15px;">
        <?php renderCheckbox('keep_layouts', 'Keep all Client document layouts? (e.g., Default_Client_Invoice.layout)', true); ?>
        <small style="display:block; margin-left: 25px;">If unchecked, all `.layout` files associated with the Client module will be deleted from `public/documents`.</small>
    </div>
    <div style="margin-bottom: 15px;">
        <?php renderCheckbox('keep_data', 'Keep all Client data tables? (Clients, Invoices, Requests, etc.)', true); ?>
        <small style="display:block; margin-left: 25px;">If unchecked, all client-related tables in the database will be permanently dropped. **This action cannot be undone.**</small>
    </div>
    <div class="button-group" style="justify-content: flex-end; margin-top: 20px;">
        <button type="button" class="button close-modal-btn">Cancel</button>
        <button type="submit" class="button delete-button">Confirm Deactivation</button>
    </div>
</form>
