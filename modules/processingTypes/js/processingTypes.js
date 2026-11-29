var apiUrl = 'php/modules/processingTypes/api.php';
var table;

$(function () {
  $('#selectAllCheckbox').on('change', function() {
    $('#processingTypeTable tbody input[type="checkbox"]').prop('checked', $(this).prop('checked'));
  });

  $('#addModal .select2').select2({
    allowClear: true,
    placeholder: "Please Select",
    dropdownParent: $('#addModal .modal-body')
  });

  table = $("#processingTypeTable").DataTable({
    "responsive": true,
    "autoWidth": false,
    'processing': true,
    'serverSide': true,
    'serverMethod': 'post',
    'order': [[1, 'asc']],
    'language': processingTypesTableLanguage,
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
      { data: 'description', render: $.fn.dataTable.render.text() },
      {
        data: 'deleted',
        orderable: false,
        render: function (data, type, row) {
          if (data == 0) {
            return '<div class="row"><div class="col-3"><button type="button" id="edit' + row.id + '" onclick="edit(' + row.id + ')" class="btn btn-success btn-sm"><i class="fas fa-pen"></i></button></div><div class="col-3"><button type="button" id="delete' + row.id + '" onclick="deactivate(' + row.id + ')" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button></div></div>';
          }
          else{
            return '<button type="button" id="reactivate' + row.id + '" onclick="reactivate(' + row.id + ')" class="btn btn-warning btn-sm">Reactivate</button>';
          }
        }
      }
    ]
  });

  $('#processingTypeForm').validate({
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
          $.post(apiUrl, $('#processingTypeForm').serialize() + '&action=save', function(obj){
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

  $('#addProcessingType').on('click', function(){
    $('#addModal').find('#id').val("");
    $('#addModal').find('#name').val("");
    $('#addModal').find('#description').val("");
    $('#addModal').modal('show');
  });

  $('#multiDeactivate').on('click', function () {
    var selectedIds = [];

    $("#processingTypeTable tbody input[type='checkbox']:checked").each(function () {
      selectedIds.push($(this).val());
    });

    if (selectedIds.length == 0) {
      alert("Please select at least one processing type to delete.");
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
          $('#addModal').find('#description').val(obj.message.description);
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
