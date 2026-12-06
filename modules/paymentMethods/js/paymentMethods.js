var apiUrl = 'php/modules/paymentMethods/api.php';
var table;

$(function () {
  $('#selectAllCheckbox').on('change', function() {
    $('#paymentMethodTable tbody input[type="checkbox"]').prop('checked', $(this).prop('checked'));
  });

  $('#addModal .select2').select2({
    allowClear: true,
    placeholder: "Please Select",
    dropdownParent: $('#addModal')
  });

  table = $("#paymentMethodTable").DataTable({
    "responsive": true,
    "autoWidth": false,
    'processing': true,
    'serverSide': true,
    'serverMethod': 'post',
    'order': [[1, 'asc']],
    'language': paymentMethodsTableLanguage,
    'ajax': {
      'url': apiUrl,
      'data': function (d) { d.action = 'list'; }
    },
    'columns': [
      {
        data: 'id',
        className: 'select-checkbox',
        orderable: false,
        render: function (data, type, row) {
            return '<input type="checkbox" class="select-checkbox" id="checkbox_' + data + '" value="'+data+'"/>';
        }
      },
      { data: 'name', render: $.fn.dataTable.render.text() },
      {
        data: 'deleted',
        orderable: false,
        render: function (data, type, row) {
          if (data == 0) {
            return '<div class="d-flex" style="gap:4px;">'
              + '<button onclick="edit(' + row.id + ')" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen"></i></button>'
              + '<button onclick="deactivate(' + row.id + ')" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>'
              + '</div>';
          }
          else{
            return '<button onclick="reactivate(' + row.id + ')" class="btn btn-sm btn-outline-warning">Reactivate</button>';
          }
        }
      }
    ]
  });

  $('#paymentMethodForm').validate({
      errorElement: 'span',
      errorPlacement: function (error, element) {
          error.addClass('invalid-feedback');
          element.closest('.form-group').append(error);
      },
      highlight: function (element, errorClass, validClass) {
          $(element).addClass('is-invalid');
      },
      unhighlight: function (element, errorClass, validClass) {
          $(element).removeClass('is-invalid');
      },
      submitHandler: function () {
          $('#spinnerLoading').show();
          $.post(apiUrl, $('#paymentMethodForm').serialize() + '&action=save', function(obj){
              if(obj.status === 'success'){
                $('#addModal').modal('hide');
                toastr["success"](obj.message, "Success:");
                table.ajax.reload();
              }
              else{
                toastr["error"](obj.message, "Failed:");
              }
              $('#spinnerLoading').hide();
          });
      }
  });

  $('#addPaymentMethod').on('click', function(){
    $('#addModal').find('#id').val("");
    $('#addModal').find('#name').val("");
    $('#addModal').modal('show');
  });

  $('#multiDeactivate').on('click', function () {
    var selectedIds = [];

    $("#paymentMethodTable tbody input[type='checkbox']:checked").each(function () {
      selectedIds.push($(this).val());
    });

    if (selectedIds.length == 0) {
      alert("Please select at least one payment method to delete.");
      return;
    }

    if (confirm('Are you sure you want to delete these items?')) {
      deleteRecords(selectedIds);
    }
  });
});

function edit(id){
  $('#spinnerLoading').show();
  $.post(apiUrl, {action: 'get', id: id}, function(obj){
      if(obj.status === 'success'){
          $('#addModal').find('#id').val(obj.message.id);
          $('#addModal').find('#name').val(obj.message.name);
          $('#addModal').find('#company').val(obj.message.customer).trigger('change');
          $('#addModal').modal('show');
      }
      else{
          toastr["error"](obj.message, "Failed:");
      }
      $('#spinnerLoading').hide();
  });
}

function deactivate(id){
  if (confirm('Are you sure you want to delete this items?')) {
    deleteRecords([id]);
  }
}

function deleteRecords(ids){
  $('#spinnerLoading').show();
  $.post(apiUrl, {action: 'delete', ids: ids}, function(obj){
      if(obj.status === 'success'){
          toastr["success"](obj.message, "Success:");
          table.ajax.reload();
      }
      else{
          toastr["error"](obj.message, "Failed:");
      }
      $('#spinnerLoading').hide();
  });
}

function reactivate(id){
  if (confirm('Are you sure you want to reactivate this items?')) {
    $('#spinnerLoading').show();
    $.post(apiUrl, {action: 'reactivate', id: id}, function(obj){
        if(obj.status === 'success'){
            toastr["success"](obj.message, "Success:");
            table.ajax.reload();
        }
        else{
            toastr["error"](obj.message, "Failed:");
        }
        $('#spinnerLoading').hide();
    });
  }
}
