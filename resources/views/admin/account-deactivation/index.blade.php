@extends('admin.app')

@section('content')
<style>
a.db-table-action.approve-btn
Specificity: (0,2,1)
 {
    background-color: #15d25e;
    color: white;
    /* color: green; */
}
</style>
    <div class="row">
        <div class="col-12">
            <div class="custome-breadcrumb">
             Account Deactivations
            </div>
        </div>
    </div>
<div class="db-card mb-5">
    <div class="db-card-header">
        <h3 class="db-card-title">Account Deactivations</h3>
    </div>

    <div class="db-card-body">
        <div class="db-table-responsive">
            <table class="db-table table stripe">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th">#</th>
                        <th class="db-table-head-th">User Name</th>
                        <th class="db-table-head-th">Email</th>
                        <th class="db-table-head-th">Reason</th>
                        <th class="db-table-head-th">Requested At</th>
                        <th class="db-table-head-th text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="db-table-body">
                    @forelse ($users as $key => $user)
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td">{{ $key + 1 }}</td>

                            <td class="db-table-body-td font-medium">
                                {{ $user->name }}
                            </td>

                            <td class="db-table-body-td">
                                {{ $user->email }}
                            </td>

                            <td class="db-table-body-td">
                                {{ $user->deactivation_reason ?? '-' }}
                            </td>

                            <td class="db-table-body-td">
                                {{ $user->updated_at->format('d M Y') }}
                            </td>

                            {{--<td class="db-table-body-td text-right">
                               
                            </a><a href="https://nula.salvocore.com/admin/menu-items/17" class="db-table-action edit modal-btn">
                            <i class="fa-solid fa-check"></i>
                            <span class="db-tooltip">Approve</span>
                            </a><a href="https://nula.salvocore.com/admin/menu-items/17/edit" class="db-table-action view modal-btn">
                                  <i class="fa-solid fa-times"></i>
                                  <span class="db-tooltip">Reject</span>
                                </a>
                            </td>--}}
                            <td class="db-table-body-td text-right">
                                @if($user->deactivation_status === 'pending')
                                    <a href="javascript:void(0)"
                                       class="db-table-action approve-btn edit modal-btn"
                                       data-id="{{ $user->id }}">
                                        <i class="fa-solid fa-check"></i>
                                        <span class="db-tooltip">Approve</span>
                                    </a>
                            
                                @elseif($user->deactivation_status === 'approved')
                                    <span class="badge bg-success">Approved</span>
                                @elseif($user->deactivation_status === 'rejected')
                                    <span class="badge bg-danger">Rejected</span>
                                @endif
                            </td>


                         
                        </tr>
                    @empty
                        <tr class="db-table-body-tr">
                            <td colspan="6" class="db-table-body-td text-center">
                                No deactivation requests found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>




@endsection
@push('js')
    <script src="{{ asset('js/addon/index.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).on('click', '.approve-btn', function () {
    let userId = $(this).data('id');

    Swal.fire({
        title: 'Are you sure?',
        text: "You want to approve this account deactivation!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Approve'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ route('admin.account-deactivations.approve', ':id') }}".replace(':id', userId),
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function (res) {
                    Swal.fire(
                        'Approved!',
                        res.message,
                        'success'
                    ).then(() => {
                        location.reload();
                    });
                }
            });
        }
    });
});
</script>
@endpush

