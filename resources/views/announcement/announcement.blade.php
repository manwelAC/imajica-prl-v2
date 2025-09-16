@extends('layouts.front-app')

@section('title')
    Announcement
@stop

@section('content')
<div class="page-wrapper">
    <div class="content container-fluid">
        <div class="row">
            <div class="col-xl-12 col-sm-12 col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-titles">Announcements</h2>
                    </div>
                    <div class="card-body">
                        <div id="announcements_inbox">
                            <div id="inbox_list" class="list-group">
                                <!-- Announcement cards will be injected here -->
                            </div>
                        </div>
                    </div>

                    <!-- Announcement Details Modal - Bootstrap 4 compatible -->
                    <div class="modal fade" id="announcementModal" tabindex="-1" role="dialog" aria-labelledby="announcementModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="announcementModalLabel">Announcement</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <h4 id="modal_title"></h4>
                                    <p class="text-muted" id="modal_meta"></p>
                                    <hr />
                                    <div id="modal_content"></div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('styles')
<style>
    .card-header {
        background-color: #2f47ba;
    }
    .card-titles {
        color: white;
    }
    .head-link-set {
        margin-bottom: 15px;
    }
    /* Announcement inbox styles */
    #inbox_list .announcement-item { cursor: pointer; }
    #inbox_list .announcement-item:hover { background-color: #f5f7ff; }
    #inbox_list .announcement-item h5 { margin: 0; }
</style>
@stop

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script>
$(document).ready(function() {
    // Fetch announcements for current user and render as inbox cards
    function loadAnnouncements() {
        $.ajax({
            url: "{{ route('announcements.user_list') }}",
            method: 'GET',
            success: function(data) {
                var container = $('#inbox_list');
                container.empty();
                if (!data || data.length === 0) {
                    container.append('<div class="list-group-item">No announcements found.</div>');
                    return;
                }

                data.forEach(function(a) {
                    var expires = a.expires_at ? moment(a.expires_at).format('MMM DD, YYYY') : 'Never';
                    var created = a.created_at ? moment(a.created_at).format('MMM DD, YYYY') : '';
                    var target = a.target_roles ? a.target_roles : 'All';

                    var card = '\n                        <a href="#" class="list-group-item list-group-item-action flex-column align-items-start announcement-item" data-id="'+a.id+'"'
                        + ' data-title="'+escapeHtml(a.title)+'"'
                        + ' data-content="'+escapeHtml(a.content)+'"'
                        + ' data-created_by="'+escapeHtml(a.created_by_name)+'"'
                        + ' data-created_at="'+escapeHtml(a.created_at)+'"'
                        + ' data-expires_at="'+escapeHtml(a.expires_at)+'"'
                        + '>\n'
                        + '<div class="d-flex w-100 justify-content-between">\n'
                        + '<h5 class="mb-1">'+escapeHtml(a.title)+'</h5>\n'
                        + '<small class="text-muted">'+created+'</small>\n'
                        + '</div>\n'
                        + '<p class="mb-1">'+escapeHtml(a.content.substring(0, 100))+(a.content.length > 100 ? '...' : '')+'</p>\n'
                        + '<small class="text-muted">Expires: '+expires+' | Target: '+escapeHtml(target)+'</small>\n'
                        + '</a>\n';

                    container.append(card);
                });
            },
            error: function() {
                $('#inbox_list').empty().append('<div class="list-group-item">Error loading announcements.</div>');
            }
        });
    }

    // Simple HTML escaper
    function escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return '';
        return String(unsafe).replace(/[&<>"'`]/g, function (s) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
                '`': '&#96;'
            })[s];
        });
    }

    // initial load
    loadAnnouncements();

    // Click handler for announcement item to open modal
    $(document).on('click', '.announcement-item', function(e) {
        e.preventDefault();
        var el = $(this);
        var title = el.data('title') || '';
        var content = el.data('content') || '';
        var createdBy = el.data('created_by') || '';
        var createdAt = el.data('created_at') ? moment(el.data('created_at')).format('MMM DD, YYYY') : '';
        var expiresAt = el.data('expires_at') ? moment(el.data('expires_at')).format('MMM DD, YYYY') : 'Never';

        $('#modal_title').text(title);
        var meta = '';
        if (createdBy) meta += 'By: ' + createdBy + ' '; 
        if (createdAt) meta += ' | ' + createdAt + ' '; 
        meta += ' | Expires: ' + expiresAt;
        $('#modal_meta').text(meta);
        $('#modal_content').html(content);

        // Show the modal using Bootstrap 4
        $('#announcementModal').modal('show');
    });
});
</script>
@stop