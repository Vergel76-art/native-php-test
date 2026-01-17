$(document).ready(function() {
    let deleteId = null;

    // Load images on page load
    loadImages();

    // Open Add Modal
    $('#btnAdd').on('click', function() {
        resetForm();
        $('#modalTitle').text('Add Image');
        $('#imageRequired').show();
        $('#image').prop('required', true);
        openModal('#modal');
    });

    // Close Modals
    $('.modal-close, #btnCancel, #btnCancelDelete').on('click', function() {
        closeModal();
    });

    // Close modal on overlay click
    $('.modal').on('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Image Preview
    $('#image').on('change', function() {
        const file = this.files[0];
        const preview = $('#imagePreview');
        preview.empty();

        if (file) {
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                $('#imageError').text('Invalid file type. Allowed: JPG, PNG, GIF, WebP');
                this.value = '';
                return;
            }

            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                $('#imageError').text('File too large. Maximum size: 5MB');
                this.value = '';
                return;
            }

            $('#imageError').text('');

            const reader = new FileReader();
            reader.onload = function(e) {
                preview.html('<img src="' + e.target.result + '" alt="Preview">');
            };
            reader.readAsDataURL(file);
        }
    });

    // Form Submit
    $('#imageForm').on('submit', function(e) {
        e.preventDefault();

        // Client-side validation
        const title = $('#title').val().trim();
        const imageId = $('#imageId').val();
        const imageFile = $('#image')[0].files[0];

        // Clear errors
        $('#titleError, #imageError').text('');

        if (!title) {
            $('#titleError').text('Title is required');
            return;
        }

        if (!imageId && !imageFile) {
            $('#imageError').text('Please select an image');
            return;
        }

        // Prepare form data
        const formData = new FormData(this);
        const url = imageId ? 'api/update.php' : 'api/create.php';

        // Disable submit button
        $('#btnSubmit').prop('disabled', true).text('Saving...');

        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showToast(response.message, 'success');
                    closeModal();

                    if (imageId) {
                        // Update existing row
                        updateTableRow(response.data);
                    } else {
                        // Add new row
                        addTableRow(response.data);
                    }

                    checkEmptyState();
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function() {
                showToast('An error occurred. Please try again.', 'error');
            },
            complete: function() {
                $('#btnSubmit').prop('disabled', false).text('Save');
            }
        });
    });

    // Edit Button Click
    $(document).on('click', '.btn-edit', function() {
        const id = $(this).data('id');
        const row = $(this).closest('tr');
        const title = row.find('td:first').text();
        const thumbnail = row.find('.thumbnail').attr('src');

        resetForm();
        $('#modalTitle').text('Edit Image');
        $('#imageId').val(id);
        $('#title').val(title);
        $('#imageRequired').hide();
        $('#image').prop('required', false);

        if (thumbnail) {
            $('#imagePreview').html('<img src="' + thumbnail + '" alt="Current">');
        }

        openModal('#modal');
    });

    // Delete Button Click
    $(document).on('click', '.btn-delete', function() {
        deleteId = $(this).data('id');
        openModal('#deleteModal');
    });

    // View Button Click
    $(document).on('click', '.btn-view', function() {
        const row = $(this).closest('tr');
        openLightbox(row);
    });

    // Thumbnail Click - Open Lightbox
    $(document).on('click', '.thumbnail', function() {
        const row = $(this).closest('tr');
        openLightbox(row);
    });

    // Title Click - Open Lightbox
    $(document).on('click', '.clickable-title', function() {
        const row = $(this).closest('tr');
        openLightbox(row);
    });

    // Close Lightbox
    $('.lightbox-close').on('click', function() {
        closeLightbox();
    });

    // Close lightbox on overlay click
    $('#lightbox').on('click', function(e) {
        if (e.target === this) {
            closeLightbox();
        }
    });

    // Close lightbox on Escape key
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            closeLightbox();
            closeModal();
        }
    });

    // Confirm Delete
    $('#btnConfirmDelete').on('click', function() {
        if (!deleteId) return;

        $(this).prop('disabled', true).text('Deleting...');

        $.ajax({
            url: 'api/delete.php',
            type: 'POST',
            data: { id: deleteId },
            success: function(response) {
                if (response.success) {
                    showToast(response.message, 'success');
                    $('tr[data-id="' + deleteId + '"]').fadeOut(300, function() {
                        $(this).remove();
                        checkEmptyState();
                    });
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function() {
                showToast('An error occurred. Please try again.', 'error');
            },
            complete: function() {
                $('#btnConfirmDelete').prop('disabled', false).text('Delete');
                closeModal();
                deleteId = null;
            }
        });
    });

    // Functions
    function loadImages() {
        $('#loading').show();
        $('#emptyState').hide();

        $.ajax({
            url: 'api/read.php',
            type: 'GET',
            success: function(response) {
                $('#loading').hide();

                if (response.success && response.data.length > 0) {
                    response.data.forEach(function(image) {
                        addTableRow(image);
                    });
                } else {
                    $('#emptyState').show();
                }
            },
            error: function() {
                $('#loading').hide();
                showToast('Failed to load images', 'error');
            }
        });
    }

    function addTableRow(image) {
        const date = new Date(image.created_at).toLocaleDateString();
        const row = `
            <tr data-id="${image.id}" data-filename="${escapeHtml(image.filename)}" data-date="${date}">
                <td class="clickable-title">${escapeHtml(image.title)}</td>
                <td><img src="uploads/${image.filename}" alt="${escapeHtml(image.title)}" class="thumbnail clickable"></td>
                <td>${escapeHtml(image.filename)}</td>
                <td>${date}</td>
                <td class="actions">
                    <button class="btn btn-primary btn-sm btn-view" data-id="${image.id}">View</button>
                    <button class="btn btn-secondary btn-sm btn-edit" data-id="${image.id}">Edit</button>
                    <button class="btn btn-danger btn-sm btn-delete" data-id="${image.id}">Delete</button>
                </td>
            </tr>
        `;
        $('#imageTable tbody').prepend(row);
        $('#emptyState').hide();
    }

    function updateTableRow(image) {
        const row = $('tr[data-id="' + image.id + '"]');
        const date = new Date(image.created_at).toLocaleDateString();

        row.find('td:eq(0)').text(image.title);
        row.find('.thumbnail').attr('src', 'uploads/' + image.filename + '?t=' + Date.now());
        row.find('td:eq(2)').text(image.filename);
        row.find('td:eq(3)').text(date);
    }

    function openModal(selector) {
        $(selector).addClass('active');
        $('body').css('overflow', 'hidden');
    }

    function closeModal() {
        $('.modal').removeClass('active');
        $('body').css('overflow', '');
    }

    function resetForm() {
        $('#imageForm')[0].reset();
        $('#imageId').val('');
        $('#imagePreview').empty();
        $('#titleError, #imageError').text('');
    }

    function checkEmptyState() {
        if ($('#imageTable tbody tr').length === 0) {
            $('#emptyState').show();
        } else {
            $('#emptyState').hide();
        }
    }

    function showToast(message, type) {
        const toast = $('#toast');
        toast.text(message).removeClass('success error').addClass(type + ' show');

        setTimeout(function() {
            toast.removeClass('show');
        }, 3000);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function openLightbox(row) {
        const title = row.find('.clickable-title').text();
        const filename = row.data('filename');
        const date = row.data('date');
        const imageSrc = 'uploads/' + filename;

        $('#lightboxImage').attr('src', imageSrc);
        $('#lightboxTitle').text(title);
        $('#lightboxDate').text('Uploaded: ' + date);
        $('#lightbox').addClass('active');
        $('body').css('overflow', 'hidden');
    }

    function closeLightbox() {
        $('#lightbox').removeClass('active');
        $('body').css('overflow', '');
    }
});
