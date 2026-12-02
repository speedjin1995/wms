<?php
require_once 'php/db_connect.php';
require_once __DIR__ . '/php/permissions.php';
session_start();

if (!isset($_SESSION['userID'])) {
  echo '<script type="text/javascript">window.location.href = "login.html";</script>';
  exit;
}
requirePagePermission('settings.roles');

$language = $_SESSION['language'];
$languageArray = $_SESSION['languageArray'];
?>

<section class="content page-modern">
  <div class="container-fluid">
    <div class="page-header">
      <h1 class="page-title"><i class="fas fa-user-shield"></i> Roles</h1>
    </div>

    <div class="card results-card show-dt-controls">
      <div class="card-header">
        <div class="results-header-left">
          <h3 class="results-title"><i class="fas fa-list"></i> Roles</h3>
        </div>
        <div class="results-header-right">
          <button type="button" class="btn btn-action btn-action-warning" id="addRole">
            <i class="fas fa-plus"></i> Add Role
          </button>
        </div>
      </div>
      <div class="card-body">
        <table id="roleTable" class="table data-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Type</th>
              <th>Permissions</th>
              <th>Users</th>
              <th><?=$languageArray['actions_code'][$language]?></th>
            </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
</section>

<div class="modal fade modal-modern" id="roleModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title" id="roleModalTitle">Role</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="roleId" value="0">
        <div class="form-group-modern">
          <label class="form-label-modern">Name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="roleName" maxlength="50">
        </div>
        <div id="permissionGrid"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-modern btn-modern-secondary" data-dismiss="modal"><?=$languageArray['close_code'][$language]?></button>
        <button type="button" class="btn btn-modern btn-modern-primary" id="saveRole"><?=$languageArray['save_code'][$language] ?? 'Save'?></button>
      </div>
    </div>
  </div>
</div>

<script>
var roleTable;
var permissionGroups = {};
var roleApi = 'php/modules/roles/api.php';

function roleCall(data, done) {
  $.post(roleApi, data, function(res) {
    if (res.status === 'success') {
      done(res);
    } else {
      toastr.error(res.message || 'Something went wrong', 'Failed:');
    }
  }, 'json').fail(function() {
    toastr.error('Something went wrong', 'Failed:');
  });
}

function renderGrid(selected, editable) {
  var $grid = $('#permissionGrid').empty();
  $.each(permissionGroups, function(group, items) {
    var $box = $('<div class="mb-3"></div>').append($('<div class="section-title"></div>').text(group));
    var $row = $('<div class="row"></div>');
    $.each(items, function(i, p) {
      var $cb = $('<input type="checkbox" class="perm-cb mr-2">').val(p.code)
        .prop('checked', selected.indexOf(p.code) !== -1)
        .prop('disabled', !editable);
      $row.append($('<div class="col-md-6"></div>').append($('<label></label>').append($cb).append(document.createTextNode(p.name))));
    });
    $grid.append($box.append($row));
  });
}

function openRole(id) {
  var show = function(role) {
    $('#roleId').val(role ? role.id : 0);
    $('#roleName').val(role ? role.role_name : '').prop('disabled', role && !role.editable);
    $('#roleModalTitle').text(role ? (role.editable ? 'Edit Role' : 'View Role') : 'Add Role');
    $('#saveRole').toggle(!role || role.editable);
    renderGrid(role ? role.permissions : [], !role || role.editable);
    $('#roleModal').modal('show');
  };
  if (id) {
    roleCall({ action: 'get', id: id }, function(res) { show(res.data); });
  } else {
    show(null);
  }
}

function deleteRole(id) {
  if (!confirm('Delete this role?')) {
    return;
  }
  roleCall({ action: 'delete', id: id }, function(res) {
    toastr.success(res.message, 'Success:');
    roleTable.ajax.reload();
  });
}

$(document).ready(function() {
  roleCall({ action: 'permissions' }, function(res) { permissionGroups = res.data; });

  roleTable = $('#roleTable').DataTable({
    responsive: true,
    autoWidth: false,
    ajax: function(d, cb) {
      $.post(roleApi, { action: 'list' }, function(res) { cb({ data: res.data || [] }); }, 'json');
    },
    columns: [
      { data: 'role_name', render: $.fn.dataTable.render.text() },
      { data: 'company', render: function(c) { return c === null ? 'Global' : 'Custom'; } },
      { data: 'perm_count' },
      { data: 'user_count' },
      {
        data: null,
        orderable: false,
        render: function(d, t, row) {
          var html = '<button type="button" onclick="openRole(' + row.id + ')" class="btn btn-action btn-action-primary btn-sm mr-1"><i class="fas fa-' + (row.company === null ? 'eye' : 'pen') + '"></i></button>';
          if (row.company !== null && row.is_system == 0) {
            html += '<button type="button" onclick="deleteRole(' + row.id + ')" class="btn btn-action btn-action-danger btn-sm"><i class="fas fa-trash"></i></button>';
          }
          return html;
        }
      }
    ]
  });

  $('#addRole').on('click', function() { openRole(0); });

  $('#saveRole').on('click', function() {
    var codes = $('.perm-cb:checked').map(function() { return this.value; }).get();
    roleCall({
      action: 'save',
      id: $('#roleId').val(),
      name: $('#roleName').val(),
      permissions: JSON.stringify(codes)
    }, function(res) {
      toastr.success(res.message, 'Success:');
      $('#roleModal').modal('hide');
      roleTable.ajax.reload();
    });
  });
});
</script>
