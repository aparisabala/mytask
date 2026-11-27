<div class="tool-box d-flex flex-row justify-content-end align-items-center bread-cum">
    @can('hrm_user_roles_store')
        <button data-prop='{"page": "addPage","server": "no"}' class="btn btn-primary btn-soft-primary d-flex justify-items-center align-items-center viewAction fw-bold me-2">
            <span class="bx bx-plus fw-bold"></span> <span class="d-none d-md-block ms-1"> {{pxLang($data['lang'],'','common.btns.crud_add')}} </span>
        </button>
    @endcan
    @if(count($data['items']) > 0)
        @can('hrm_user_roles_bulk_update')
            {{-- <button class="btn btn-success btn-soft-success d-flex justify-items-center align-items-center  fw-bold  me-2 updateAllAdminUser"><span class="bx bx-save"></span> <span class="d-none d-md-block ms-1"> {{pxLang($data['lang'],'','common.btns.crud_update')}}   </span> </button> --}}
        @endcan
        @can('hrm_user_roles_delete')
            <button class="btn btn-danger btn-soft-danger d-flex justify-items-center align-items-center  fw-bold me-2 deleteAllAdminUser"><span class="bx bx-trash"></span> <span class="d-none d-md-block ms-1">  {{pxLang($data['lang'],'','common.btns.crud_delete')}}   </span> </button>
        @endcan
        @can('hrm_user_roles_pdf')
            <button class="btn btn-info btn-soft-info d-flex justify-items-center align-items-center  fw-bold  me-2" id="downloadAdminUserPdf"  data-pdf-op='{"file_name":"{{ config('i.service_domain').'_adminuser_list'  }}"}'><span class="bx bxs-file-pdf"></span> <span class="d-none d-md-block ms-1"> {{pxLang($data['lang'],'','common.btns.crud_pdf')}}  </span> </button>
        @endcan
        @can('hrm_user_roles_excel')
            <button class="btn btn-warning btn-soft-warning d-flex justify-items-center align-items-center  fw-bold" id="downloadAdminUserExcel"  data-excel-op='{"file_name":"{{ config('i.service_domain').'_adminuser_list'  }}"}'><span class="bx bxs-file-export"></span> <span class="d-none d-md-block ms-1"> {{pxLang($data['lang'],'','common.btns.crud_excel')}}  </span> </button>
        @endcan
    @endif
</div>

