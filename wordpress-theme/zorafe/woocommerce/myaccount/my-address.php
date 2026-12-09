<?php
/**
 * Zorafe App-Style My Addresses Page
 *
 * Top "+ Add new address" button opens an inline form; Saved Addresses cards below
 * display Location Pin icon, label, green "Selected" badge, and click-to-select.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_id   = get_current_user_id();
$user      = wp_get_current_user();
$addresses = function_exists( 'zorafe_get_user_saved_addresses' ) ? zorafe_get_user_saved_addresses( $user_id ) : array();
$districts = function_exists( 'zorafe_get_bd_districts_map' ) ? zorafe_get_bd_districts_map() : array( 'BD-13' => 'Dhaka' );

$default_name  = trim( (string) get_user_meta( $user_id, 'billing_first_name', true ) );
if ( '' === $default_name && $user ) {
    $default_name = trim( (string) $user->display_name );
}
$default_phone = trim( (string) get_user_meta( $user_id, 'billing_phone', true ) );
$ajax_url      = admin_url( 'admin-ajax.php' );
$ajax_nonce    = wp_create_nonce( 'zorafe_ajax_nonce' );
?>

<div class="zorafe-addr-page">
    <h2 class="zorafe-addr-heading">My Addresses</h2>

    <!-- Top "+ Add new address" Button Card -->
    <button type="button" id="zorafe-open-addr-form" class="zorafe-addr-add-btn">
        <span class="zorafe-addr-plus-icon" aria-hidden="true">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
        </span>
        <span>Add new address</span>
    </button>

    <!-- Collapsible Add / Edit Address Form -->
    <div id="zorafe-addr-form-wrap" class="zorafe-addr-form-card is-hidden">
        <div class="zorafe-addr-form-head">
            <h3 id="zorafe-addr-form-title">Add New Address</h3>
            <button type="button" id="zorafe-cancel-addr-top" class="zorafe-addr-close-x" aria-label="Close form">&times;</button>
        </div>

        <form id="zorafe-addr-form">
            <input type="hidden" id="zorafe-addr-id" name="address_id" value="" />
            <input type="hidden" id="zorafe-addr-label" name="label" value="Home" />

            <div class="zorafe-addr-field">
                <label>Address Label</label>
                <div class="zorafe-addr-label-pills" id="zorafe-addr-label-pills">
                    <button type="button" data-addr-label="Home" class="zorafe-addr-label-pill is-active">Home</button>
                    <button type="button" data-addr-label="Office" class="zorafe-addr-label-pill">Office</button>
                    <button type="button" data-addr-label="Other" class="zorafe-addr-label-pill">Other</button>
                </div>
            </div>

            <div class="zorafe-addr-form-grid">
                <div class="zorafe-addr-field">
                    <label for="zorafe-addr-name">Full Name *</label>
                    <input type="text" id="zorafe-addr-name" name="name" required placeholder="Recipient full name" value="<?php echo esc_attr( $default_name ); ?>" />
                </div>

                <div class="zorafe-addr-field">
                    <label for="zorafe-addr-phone">Mobile Number *</label>
                    <input type="text" id="zorafe-addr-phone" name="phone" required placeholder="017XXXXXXXX" value="<?php echo esc_attr( $default_phone ); ?>" />
                </div>
            </div>

            <div class="zorafe-addr-field">
                <label for="zorafe-addr-state">District *</label>
                <select id="zorafe-addr-state" name="state" required>
                    <?php foreach ( $districts as $code => $title ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( 'BD-13', $code ); ?>>
                            <?php echo esc_html( $title ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="zorafe-addr-field">
                <label for="zorafe-addr-line1">Full Delivery Address *</label>
                <input type="text" id="zorafe-addr-line1" name="address_1" required placeholder="House, Road, Block, Area (e.g. Omar Ali Matabbar Rd)" />
            </div>

            <div id="zorafe-addr-error" class="zorafe-addr-error is-hidden"></div>

            <div class="zorafe-addr-form-actions">
                <button type="submit" id="zorafe-addr-save-btn" class="zorafe-addr-save-btn">Save Address</button>
                <button type="button" id="zorafe-cancel-addr-btn" class="zorafe-addr-cancel-btn">Cancel</button>
            </div>
        </form>
    </div>

    <!-- Saved Addresses List -->
    <div class="zorafe-addr-saved-wrap">
        <h3 class="zorafe-addr-section-title">Saved Addresses</h3>
        <div id="zorafe-saved-addresses-list" class="zorafe-addr-list">
            <?php if ( empty( $addresses ) ) : ?>
                <div class="zorafe-addr-empty">No saved addresses yet. Click &ldquo;Add new address&rdquo; above to add one.</div>
            <?php else : ?>
                <?php foreach ( $addresses as $addr ) :
                    $is_selected = ! empty( $addr['selected'] );
                    $line_full   = implode( ', ', array_filter( array( $addr['address_1'], $addr['state_name'], 'Bangladesh' ) ) );
                    $meta_line   = implode( ' • ', array_filter( array( $addr['name'], $addr['phone'] ) ) );
                    ?>
                    <div class="zorafe-addr-card <?php echo $is_selected ? 'is-selected' : ''; ?>" data-addr-card data-id="<?php echo esc_attr( $addr['id'] ); ?>">
                        <div class="zorafe-addr-pin-box" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                        </div>

                        <div class="zorafe-addr-card-body">
                            <div class="zorafe-addr-card-top">
                                <span class="zorafe-addr-card-label"><?php echo esc_html( $addr['label'] ); ?></span>
                                <?php if ( $is_selected ) : ?>
                                    <span class="zorafe-addr-selected-badge">Selected</span>
                                <?php endif; ?>
                            </div>
                            <div class="zorafe-addr-card-line"><?php echo esc_html( $line_full ); ?></div>
                            <?php if ( '' !== $meta_line ) : ?>
                                <div class="zorafe-addr-card-meta"><?php echo esc_html( $meta_line ); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="zorafe-addr-card-actions">
                            <button type="button" data-addr-edit="<?php echo esc_attr( $addr['id'] ); ?>" class="zorafe-addr-icon-btn" title="Edit address">Edit</button>
                            <button type="button" data-addr-delete="<?php echo esc_attr( $addr['id'] ); ?>" class="zorafe-addr-icon-btn is-danger" title="Delete address">Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
    var ajaxNonce = <?php echo wp_json_encode( $ajax_nonce ); ?>;
    var addressesData = <?php echo wp_json_encode( array_values( $addresses ) ); ?>;
    var defaultName = <?php echo wp_json_encode( $default_name ); ?>;
    var defaultPhone = <?php echo wp_json_encode( $default_phone ); ?>;

    var openBtn = document.getElementById("zorafe-open-addr-form");
    var formWrap = document.getElementById("zorafe-addr-form-wrap");
    var formEl = document.getElementById("zorafe-addr-form");
    var formTitle = document.getElementById("zorafe-addr-form-title");
    var cancelBtn = document.getElementById("zorafe-cancel-addr-btn");
    var cancelTop = document.getElementById("zorafe-cancel-addr-top");
    var saveBtn = document.getElementById("zorafe-addr-save-btn");
    var errBox = document.getElementById("zorafe-addr-error");
    var listEl = document.getElementById("zorafe-saved-addresses-list");

    var idInput = document.getElementById("zorafe-addr-id");
    var labelInput = document.getElementById("zorafe-addr-label");
    var nameInput = document.getElementById("zorafe-addr-name");
    var phoneInput = document.getElementById("zorafe-addr-phone");
    var stateInput = document.getElementById("zorafe-addr-state");
    var line1Input = document.getElementById("zorafe-addr-line1");
    var pillsWrap = document.getElementById("zorafe-addr-label-pills");

    function escHtml(str) {
        var d = document.createElement("div");
        d.textContent = str == null ? "" : String(str);
        return d.innerHTML;
    }

    function setLabelPill(label) {
        var target = label || "Home";
        if (labelInput) labelInput.value = target;
        if (!pillsWrap) return;
        pillsWrap.querySelectorAll("[data-addr-label]").forEach(function (btn) {
            btn.classList.toggle("is-active", btn.getAttribute("data-addr-label") === target);
        });
    }

    function showError(msg) {
        if (!errBox) return;
        if (msg) {
            errBox.textContent = msg;
            errBox.classList.remove("is-hidden");
        } else {
            errBox.textContent = "";
            errBox.classList.add("is-hidden");
        }
    }

    function openForm(addr) {
        showError("");
        if (addr) {
            formTitle.textContent = "Edit Address";
            idInput.value = addr.id || "";
            setLabelPill(addr.label || "Home");
            nameInput.value = addr.name || defaultName || "";
            phoneInput.value = addr.phone || defaultPhone || "";
            stateInput.value = addr.state || "BD-13";
            line1Input.value = addr.address_1 || "";
        } else {
            formTitle.textContent = "Add New Address";
            idInput.value = "";
            setLabelPill("Home");
            nameInput.value = defaultName || "";
            phoneInput.value = defaultPhone || "";
            stateInput.value = "BD-13";
            line1Input.value = "";
        }
        formWrap.classList.remove("is-hidden");
        line1Input.focus();
    }

    function closeForm() {
        formWrap.classList.add("is-hidden");
        showError("");
    }

    function renderAddresses(list) {
        addressesData = Array.isArray(list) ? list : [];
        if (!listEl) return;
        if (addressesData.length === 0) {
            listEl.innerHTML = '<div class="zorafe-addr-empty">No saved addresses yet. Click &ldquo;Add new address&rdquo; above to add one.</div>';
            return;
        }
        listEl.innerHTML = addressesData
            .map(function (addr) {
                var fullLine = [addr.address_1, addr.state_name, "Bangladesh"].filter(Boolean).join(", ");
                var metaLine = [addr.name, addr.phone].filter(Boolean).join(" • ");
                return (
                    '<div class="zorafe-addr-card ' + (addr.selected ? "is-selected" : "") + '" data-addr-card data-id="' + escHtml(addr.id) + '">' +
                        '<div class="zorafe-addr-pin-box" aria-hidden="true">' +
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' +
                                '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />' +
                                '<circle cx="12" cy="10" r="3" />' +
                            '</svg>' +
                        '</div>' +
                        '<div class="zorafe-addr-card-body">' +
                            '<div class="zorafe-addr-card-top">' +
                                '<span class="zorafe-addr-card-label">' + escHtml(addr.label || "Home") + '</span>' +
                                (addr.selected ? '<span class="zorafe-addr-selected-badge">Selected</span>' : "") +
                            '</div>' +
                            '<div class="zorafe-addr-card-line">' + escHtml(fullLine) + '</div>' +
                            (metaLine ? '<div class="zorafe-addr-card-meta">' + escHtml(metaLine) + '</div>' : "") +
                        '</div>' +
                        '<div class="zorafe-addr-card-actions">' +
                            '<button type="button" data-addr-edit="' + escHtml(addr.id) + '" class="zorafe-addr-icon-btn">Edit</button>' +
                            '<button type="button" data-addr-delete="' + escHtml(addr.id) + '" class="zorafe-addr-icon-btn is-danger">Delete</button>' +
                        '</div>' +
                    '</div>'
                );
            })
            .join("");
    }

    async function callAddrAjax(action, payload) {
        var body = new URLSearchParams(Object.assign({ action: action, nonce: ajaxNonce }, payload || {}));
        var res = await fetch(ajaxUrl, {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
            body: body.toString()
        });
        return res.json();
    }

    if (openBtn) {
        openBtn.addEventListener("click", function () {
            if (formWrap.classList.contains("is-hidden")) {
                openForm(null);
            } else {
                closeForm();
            }
        });
    }
    if (cancelBtn) cancelBtn.addEventListener("click", closeForm);
    if (cancelTop) cancelTop.addEventListener("click", closeForm);

    if (pillsWrap) {
        pillsWrap.addEventListener("click", function (e) {
            var pill = e.target.closest("[data-addr-label]");
            if (pill) setLabelPill(pill.getAttribute("data-addr-label"));
        });
    }

    if (formEl) {
        formEl.addEventListener("submit", async function (e) {
            e.preventDefault();
            showError("");
            var orig = saveBtn.textContent;
            saveBtn.disabled = true;
            saveBtn.textContent = "Saving...";
            try {
                var json = await callAddrAjax("zorafe_save_user_address", {
                    address_id: idInput.value,
                    label: labelInput.value,
                    name: nameInput.value.trim(),
                    phone: phoneInput.value.trim(),
                    state: stateInput.value,
                    address_1: line1Input.value.trim()
                });
                if (json && json.success && json.data && json.data.addresses) {
                    renderAddresses(json.data.addresses);
                    closeForm();
                } else {
                    showError((json && json.data && json.data.message) ? json.data.message : "Could not save address.");
                }
            } catch (err) {
                showError("Network error while saving address.");
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = orig;
            }
        });
    }

    if (listEl) {
        listEl.addEventListener("click", async function (e) {
            var editBtn = e.target.closest("[data-addr-edit]");
            if (editBtn) {
                e.stopPropagation();
                var editId = editBtn.getAttribute("data-addr-edit");
                var target = addressesData.find(function (a) { return a.id === editId; });
                if (target) openForm(target);
                return;
            }

            var delBtn = e.target.closest("[data-addr-delete]");
            if (delBtn) {
                e.stopPropagation();
                var delId = delBtn.getAttribute("data-addr-delete");
                var delJson = await callAddrAjax("zorafe_delete_user_address", { address_id: delId });
                if (delJson && delJson.success && delJson.data && delJson.data.addresses) {
                    renderAddresses(delJson.data.addresses);
                }
                return;
            }

            var card = e.target.closest("[data-addr-card]");
            if (card) {
                var cardId = card.getAttribute("data-id");
                var selJson = await callAddrAjax("zorafe_select_user_address", { address_id: cardId });
                if (selJson && selJson.success && selJson.data && selJson.data.addresses) {
                    renderAddresses(selJson.data.addresses);
                }
            }
        });
    }
})();
</script>

