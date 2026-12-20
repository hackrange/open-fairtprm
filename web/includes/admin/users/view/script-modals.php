<?php /*
   includes/admin/users.php: Modal script: edit, groups, delete with reassignment typeahead. Included in place; runs
   in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
    let currentUserGroups = [];
    let currentUserId = null;

    function openCreateUserModal() { document.getElementById('createUserModal').style.display = 'block'; }
    function closeCreateUserModal() { document.getElementById('createUserModal').style.display = 'none'; }

    function openEditModal(userId, fullName, email, isAdmin, isSuperAdmin) {
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_full_name').value = fullName;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_is_admin').checked = isAdmin;
        document.getElementById('edit_is_super_admin').checked = isSuperAdmin;
        document.getElementById('editUserModal').style.display = 'block';
    }
    function closeEditModal() { document.getElementById('editUserModal').style.display = 'none'; }

    // Connected-tenant picker: visible while any ticked group carries
    // posture.view (Posture Management, or a custom group given it).
    function syncPostureTenantPicker() {
        const picker = document.getElementById('postureTenantPicker');
        if (picker) picker.style.display = document.querySelector('.group-checkbox[data-posture="1"]:checked') ? 'block' : 'none';
    }
    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches && e.target.matches('.group-checkbox')) syncPostureTenantPicker();
    });

    function openAssignGroupsModal(userId, fullName, userGroups, postureTenantKeys) {
        currentUserId = userId;
        currentUserGroups = userGroups || [];
        const grants = postureTenantKeys || [];
        document.getElementById('assign_user_id').value = userId;
        document.getElementById('assign_groups_username').textContent = <?php echo json_encode(t('admin_users.assigning_groups_for')); ?> + fullName;
        document.querySelectorAll('.group-checkbox').forEach(cb => {
            cb.checked = currentUserGroups.includes(cb.getAttribute('data-group-name'));
        });
        document.querySelectorAll('.posture-tenant-checkbox').forEach(cb => {
            cb.checked = grants.includes(cb.value);
        });
        syncPostureTenantPicker();
        document.getElementById('assignGroupsModal').style.display = 'block';
    }
    function closeAssignGroupsModal() { document.getElementById('assignGroupsModal').style.display = 'none'; }

    let _savingGroups = false;
    async function saveGroupAssignments() {
        if (_savingGroups) return;
        _savingGroups = true;
        const checkboxes = document.querySelectorAll('.group-checkbox');
        const selectedGroupIds = [];

        checkboxes.forEach(cb => {
            if (cb.checked) {
                selectedGroupIds.push(cb.getAttribute('data-group-id'));
            }
        });

        // Single batch POST — server computes the diff, avoids CSRF token rotation issues
        const resp = await fetch('admin.php?section=users', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                csrf_token: '<?php echo e($csrfToken); ?>',
                user_id: currentUserId,
                group_ids: JSON.stringify(selectedGroupIds),
                posture_tenants: JSON.stringify(Array.from(document.querySelectorAll('.posture-tenant-checkbox:checked')).map(cb => cb.value)),
                sync_user_groups: '1'
            })
        });

        if (!resp.ok) {
            _savingGroups = false;
            alert(<?php echo json_encode(t('admin_users.err_update_groups_failed')); ?>);
            return;
        }
        // Navigate with a GET, never location.reload(): right after Create/Edit
        // User this page is a POST result, and reloading it re-submits that form
        // with its already-consumed CSRF token (HTTP 403).
        window.location.replace('admin.php?section=users');
    }

    function confirmImpersonate(userId, fullName) {
        if (confirm(<?php echo json_encode(t('admin_users.impersonate_confirm_prefix')); ?> + fullName + <?php echo json_encode(t('admin_users.impersonate_confirm_suffix')); ?>)) {
            document.getElementById('impersonate_target_user_id').value = userId;
            document.getElementById('impersonateForm').submit();
        }
    }

    window.onclick = function(event) {
        ['editUserModal', 'createUserModal', 'assignGroupsModal'].forEach(id => {
            if (event.target == document.getElementById(id)) {
                document.getElementById(id).style.display = 'none';
            }
        });
    }
</script>

<script nonce="<?php echo cspNonce(); ?>">
// Delete user modal functions
let reassignUsersData = [];
let deleteUserIdExclude = 0;

// Load user data for typeahead
try {
    reassignUsersData = JSON.parse(document.getElementById('reassign_users_data').textContent);
} catch (e) {
    console.error('Failed to load users data:', e);
}

function confirmDeleteUser(userId, fullName, username) {
    // Set basic info
    document.getElementById('delete_user_id').value = userId;
    document.getElementById('delete_user_info').innerHTML = <?php echo json_encode(t('admin_users.delete_confirm_prefix')); ?> + escapeHtml(fullName) + '</strong> (' + escapeHtml(username) + <?php echo json_encode(t('admin_users.delete_confirm_suffix')); ?>;

    // Store the user being deleted to exclude from typeahead
    deleteUserIdExclude = userId;

    // Clear any previous selection
    clearReassignUser();

    // Fetch vendor data for this user
    fetch('api/get-user-vendors.php?user_id=' + userId)
        .then(response => response.json())
        .then(data => {
            const vendorsSection = document.getElementById('delete_user_vendors_section');
            const noVendorsSection = document.getElementById('delete_user_no_vendors');
            const vendorList = document.getElementById('delete_user_vendor_list');
            const stakeholderList = document.getElementById('delete_user_stakeholder_list');
            const stakeholderSection = document.getElementById('delete_user_stakeholder_section');

            if (data.vendors && data.vendors.length > 0) {
                // Show vendors
                let vendorHtml = '<ul style="margin: 0; padding-left: 20px;">';
                data.vendors.forEach(v => {
                    vendorHtml += '<li>' + escapeHtml(v.vendor_name) + ' <span style="color: #999;">(' + v.status + ')</span></li>';
                });
                vendorHtml += '</ul>';
                vendorList.innerHTML = vendorHtml;
                vendorsSection.style.display = 'block';
                noVendorsSection.style.display = 'none';
            } else {
                vendorList.innerHTML = <?php echo json_encode(t('admin_users.none_em')); ?>;
            }

            if (data.stakeholder_assignments && data.stakeholder_assignments.length > 0) {
                // Show stakeholder assignments
                let stakeholderHtml = '<ul style="margin: 0; padding-left: 20px;">';
                data.stakeholder_assignments.forEach(s => {
                    stakeholderHtml += '<li>' + escapeHtml(s.vendor_name) + ' <span style="color: #999;">(' + s.role + ')</span></li>';
                });
                stakeholderHtml += '</ul>';
                stakeholderList.innerHTML = stakeholderHtml;
                stakeholderSection.style.display = 'block';
            } else {
                stakeholderSection.style.display = 'none';
            }

            // Show appropriate section
            if ((data.vendors && data.vendors.length > 0) || (data.stakeholder_assignments && data.stakeholder_assignments.length > 0)) {
                vendorsSection.style.display = 'block';
                noVendorsSection.style.display = 'none';
            } else {
                vendorsSection.style.display = 'none';
                noVendorsSection.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error fetching vendor data:', error);
            document.getElementById('delete_user_vendors_section').style.display = 'none';
            document.getElementById('delete_user_no_vendors').style.display = 'block';
        });

    // Open modal
    document.getElementById('deleteUserModal').style.display = 'flex';
}

function closeDeleteUserModal() {
    document.getElementById('deleteUserModal').style.display = 'none';
    document.getElementById('reassign_user_dropdown').style.display = 'none';
}

// Typeahead for reassign user
const reassignInput = document.getElementById('reassign_user_input');
const reassignDropdown = document.getElementById('reassign_user_dropdown');
const reassignClearBtn = document.getElementById('reassign_clear_btn');
let reassignDebounce = null;

reassignInput.addEventListener('input', function() {
    clearTimeout(reassignDebounce);
    const query = this.value.toLowerCase().trim();

    reassignClearBtn.style.display = query.length > 0 ? 'block' : 'none';

    if (query.length < 1) {
        reassignDropdown.style.display = 'none';
        return;
    }

    reassignDebounce = setTimeout(() => {
        const matches = reassignUsersData.filter(u => {
            if (u.id == deleteUserIdExclude) return false;
            return u.full_name.toLowerCase().includes(query) ||
                   u.username.toLowerCase().includes(query) ||
                   u.email.toLowerCase().includes(query);
        }).slice(0, 10);

        if (matches.length > 0) {
            let html = '';
            matches.forEach(u => {
                html += '<div class="reassign-option hover-bg-gray" data-id="' + u.id + '" data-name="' + escapeHtml(u.full_name) + '" style="padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: background 0.15s;">';
                html += '<div style="font-weight: 500; color: #333;">' + escapeHtml(u.full_name) + '</div>';
                html += '<div style="font-size: 12px; color: #666;">' + escapeHtml(u.username) + ' &bull; ' + escapeHtml(u.email) + '</div>';
                html += '</div>';
            });
            reassignDropdown.innerHTML = html;
            reassignDropdown.style.display = 'block';

            // Add click handlers
            reassignDropdown.querySelectorAll('.reassign-option').forEach(opt => {
                opt.addEventListener('click', function() {
                    selectReassignUser(this.dataset.id, this.dataset.name);
                });
            });
        } else {
            reassignDropdown.innerHTML = '<div style="padding: 10px 12px; color: #999; font-size: 13px;">' + <?php echo json_encode(t('admin_users.no_users_found')); ?> + '</div>';
            reassignDropdown.style.display = 'block';
        }
    }, 150);
});

reassignInput.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        reassignDropdown.style.display = 'none';
    }
});

function selectReassignUser(userId, fullName) {
    document.getElementById('reassign_user_id').value = userId;
    document.getElementById('reassign_user_selected_name').textContent = fullName;
    document.getElementById('reassign_user_selected').style.display = 'block';
    reassignInput.value = '';
    reassignInput.style.display = 'none';
    reassignDropdown.style.display = 'none';
    reassignClearBtn.style.display = 'none';
}

function clearReassignUser() {
    document.getElementById('reassign_user_id').value = '0';
    document.getElementById('reassign_user_selected').style.display = 'none';
    reassignInput.value = '';
    reassignInput.style.display = 'block';
    reassignDropdown.style.display = 'none';
    reassignClearBtn.style.display = 'none';
}

// Escape HTML helper
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal when clicking outside
document.getElementById('deleteUserModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteUserModal();
    }
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!reassignInput.contains(e.target) && !reassignDropdown.contains(e.target)) {
        reassignDropdown.style.display = 'none';
    }
});
</script>
