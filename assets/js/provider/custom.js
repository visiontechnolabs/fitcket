let pageIndex = 1;
let searchQuery = '';
//  fetchBookings(pageIndex);

//     $(document).on('click', '#paginationContainer .page-link', function (e) {
//         e.preventDefault();
//         const page = parseInt($(this).attr('data-page'), 10);
//         if (!isNaN(page)) {
//             pageIndex = page;
//             fetchBookings(pageIndex, searchQuery);
//         }
//     });

//     $('input[type="text"]').on('input', function () {
//         searchQuery = $(this).val();
//         pageIndex = 1;
//         fetchBookings(pageIndex, searchQuery);
//     });

function fetchBookings(page = 1, search = '') {
    $.ajax({
        url: GET_BOOKINGS_URL,
        type: 'GET',
        data: {
            page: page,
            search: search
        },
        success: function (response) {
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            console.log('Fetched data:', data);
            renderBookings(data.bookings, data.page, data.limit);
            renderPagination(data.page, data.total, data.limit);
        },
        error: function (xhr, status, error) {
            console.error('AJAX Error:', status, error);
            $('#bookingTableBody').html('<tr><td colspan="6" class="text-center">Error loading bookings</td></tr>');
        }
    });
}

function renderBookings(bookings, page, limit) {
    let html = '';
    const offset = (page - 1) * limit;

    if (bookings.length === 0) {
        html = '<tr><td colspan="6" class="text-center">No bookings found</td></tr>';
    } else {
        bookings.forEach((booking, index) => {
            html += `
                <tr>
                    <td>${offset + index + 1}</td>
                    <td>${booking.name}</td>
                    <td>${booking.mobile}</td>
                    <td>${booking.created_at}</td>
                    <td>₹${booking.total}</td>
                    <td>
                        <a href="${BASE_URL}provider/booking/${booking.id}" class="btn btn-sm btn-primary">View</a>
                    </td>
                </tr>`;
        });
    }
    $('#bookingTableBody').html(html);
}

function renderPagination(current, total, limit) {
    let totalPages = Math.ceil(total / limit);
    let pagination = '';

    if (totalPages <= 1) {
        $('#paginationContainer').html('');
        return;
    }

    if (current > 1) {
        pagination += `<li class="page-item"><a class="page-link" href="#" data-page="${current - 1}">Previous</a></li>`;
    }

    let startPage, endPage;
    if (totalPages <= 3) {
        startPage = 1;
        endPage = totalPages;
    } else if (current <= 2) {
        startPage = 1;
        endPage = 3;
    } else if (current >= totalPages - 1) {
        startPage = totalPages - 2;
        endPage = totalPages;
    } else {
        startPage = current - 1;
        endPage = current + 1;
    }

    for (let i = startPage; i <= endPage; i++) {
        pagination += `
            <li class="page-item ${i === current ? 'active' : ''}">
                <a class="page-link" href="#" data-page="${i}">${i}</a>
            </li>`;
    }

    if (current < totalPages) {
        pagination += `<li class="page-item"><a class="page-link" href="#" data-page="${current + 1}">Next</a></li>`;
    }

    $('#paginationContainer').html(pagination);
}
$("#service_form").on("submit", function (e) {
		e.preventDefault();

		const form = this;
		if (!form.checkValidity()) {
			form.classList.add("was-validated");
			return;
		}

		const formData = new FormData(this);

		$.ajax({
			url: site_url + "provider/service/save",
			type: "POST",
			data: formData,
			contentType: false,
			processData: false,
			dataType: "json", // Make sure the server returns JSON
			success: function (response) {
				if (response.status === "success") {
					Swal.fire({
						icon: "success",
						title: "Success",
						text: response.message || "Service saved successfully!",
						confirmButtonColor: "#3085d6",
						confirmButtonText: "OK",
					});

					form.reset();
					$("#image_preview").attr("src", defaultImage);
					form.classList.remove("was-validated");
				} else {
					Swal.fire({
						icon: "warning",
						title: "Notice",
						text: response.message || "Category already exists.",
						confirmButtonColor: "#d33",
						confirmButtonText: "OK",
					});
				}
			},
			error: function (xhr) {
				Swal.fire({
					icon: "error",
					title: "Oops...",
					text: "Something went wrong while saving the category.",
				});
			},
		});
	});
    $(document).on("click", ".toggle-status-btn_service", function () {
	const button = $(this);
	const postId = button.data("id");
	const newStatus = button.data("status");

	$.ajax({
		url: site_url + "provider/service/toggle_status",
		type: "POST",
		data: { id: postId, status: newStatus },
		dataType: "json",
		success: function (res) {
			if (res.success) {
				Swal.fire({
					icon: "success",
					title: res.message,
					timer: 2000,
					showConfirmButton: false,
				});
				setTimeout(function () {
					location.reload();
				}, 2000);
			} else {
				Swal.fire("Error", res.message, "error");
			}
		},
		error: function () {
			Swal.fire("Error", "Something went wrong!", "error");
		},
	});
});
// customer pagiantion
$(document).ready(function () {
	function loadCustomers(page = 1, search = "") {
		$.ajax({
			url: site_url + "provider/customers/get_customers_ajax",
			type: "GET",
			data: { page: page, search: search },
			dataType: "json",
			success: function (res) {
				let html = "";
				$.each(res.customers, function (index, c) {
					html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${c.name}</td>
                            <td>${c.mobile}</td>
                            <td>${c.email}</td>
							<td>
						<a href="<?= base_url('customers/view/' . $item->id); ?>" class="btn btn-primary btn-sm radius-30 px-4">
							View Details
						</a>
						</td>
						

                        </tr>
                    `;
				});
				$("#customerTableBody").html(html);

				// Pagination
				let totalPages = Math.ceil(res.total / res.limit);
				let pagHtml = "";
				for (let i = 1; i <= totalPages; i++) {
					pagHtml += `<li class="page-item ${
						res.page == i ? "active" : ""
					}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
				}
				$(".pagination").html(pagHtml);
			},
		});
	}

	// Initial load
	loadCustomers();

	// Pagination click
	$(document).on("click", ".pagination .page-link", function (e) {
		e.preventDefault();
		let page = $(this).data("page");
		let search = $(".form-control").val();
		loadCustomers(page, search);
	});

	// Search input
	$(".form-control").on("input", function () {
		let search = $(this).val();
		loadCustomers(1, search);
	});
});
$("#edit_service_form").on("submit", function (e) {
	e.preventDefault();
	// alert('hh');
	// return;
	var formData = new FormData(this);

	$.ajax({
		url: site_url + "provider/service/update",
		type: "POST",
		data: formData,
		contentType: false,
		processData: false,
		dataType: "json",
		success: function (response) {
			if (response.status) {
				Swal.fire({
					icon: "success",
					title: "Updated",
					text: response.message,
					timer: 2000,
					showConfirmButton: false,
				}).then(() => {
					window.location.href = site_url + "service";
				});
			} else {
				Swal.fire({
					icon: "error",
					title: "Error",
					text: response.message,
				});
			}
		},
		error: function () {
			Swal.fire("Error", "Something went wrong!", "error");
		},
	});
});
$(document).ready(function () {
	$("#ProfileForm").on("submit", function (e) {
		e.preventDefault();

		let form = this;
		let formData = new FormData(form);

		// Clear previous validation errors
		$(".is-invalid").removeClass("is-invalid");
		$(".invalid-feedback").remove();

		let isValid = true;

		$(form)
			.find("input, select, textarea")
			.each(function () {
				let $input = $(this);
				let value = $input.val();

				// Skip disabled or hidden fields
				if ($input.is(":disabled") || $input.is(":hidden")) return;

				// Handle multi-select
				if ($input.is("select[multiple]")) {
					if ($input.prop("required") && (!value || value.length === 0)) {
						$input.addClass("is-invalid");
						$input.after(
							'<div class="invalid-feedback">This field is required.</div>'
						);
						isValid = false;
					}
					return; // skip further checks for multi-select
				}

				// General required field validation
				if (
					$input.prop("required") &&
					(value === null || $.trim(value) === "")
				) {
					$input.addClass("is-invalid");
					$input.after(
						'<div class="invalid-feedback">This field is required.</div>'
					);
					isValid = false;
				}
			});

		if (!isValid) return;

		// Optional: disable submit button during save
		let $submitBtn = $(form).find('button[type="submit"]');
		$submitBtn.prop("disabled", true).text("Saving...");

		$.ajax({
			url: site_url + "provider/profile/save",
			type: "POST",
			data: formData,
			processData: false,
			contentType: false,
			success: function (response) {
				Swal.fire({
					icon: "success",
					title: "Profile Updated!",
					text: "Your information has been successfully saved.",
					confirmButtonColor: "#28a745",
				});
			},
			error: function (xhr) {
				Swal.fire({
					icon: "error",
					title: "Error",
					text: "Something went wrong. Please try again!",
					confirmButtonColor: "#dc3545",
				});
			},
			complete: function () {
				// Re-enable the submit button
				$submitBtn.prop("disabled", false).text("Save");
			},
		});
	});
});
function loadServices(page = 1, search = "") {
	$.ajax({
		url: site_url + "provider/service/fetch_services",
		method: "POST",
		data: { page, search },
		dataType: "json",
		success: function (res) {
			if (res.status === "success") {
				renderTable(res.data);
				renderPagination(res.total, res.page, res.limit, search);
			}
		},
	});
}

function renderTable(data) {
	let html = "";
	if (data.length === 0) {
		html = '<tr><td colspan="6">No records found</td></tr>';
	} else {
		data.forEach((item, index) => {
			html += `<tr>
                <td>${index + 1}</td>
                <td><img src="${site_url + item.image}" width="50"/></td>
                <td>${item.name}</td>
                <td>
                  ${
										item.isActive == 1
											? `<div class="d-flex align-items-center text-success">
                          <i class="bx bx-radio-circle-marked bx-burst bx-rotate-90 align-middle font-18 me-1"></i>
                          <span>Published</span>
                        </div>`
											: `<div class="d-flex align-items-center text-danger">
                          <i class="bx bx-radio-circle-marked bx-burst bx-rotate-90 align-middle font-18 me-1"></i>
                          <span>Unpublished</span>
                        </div>`
									}
                </td>
                <td>
                  <div class="d-flex order-actions align-items-center">
                    <a href="${site_url}edit_service/${
				item.id
			}" class="me-2" title="Edit">
                      <i class="bx bxs-edit"></i>
                    </a>
                    ${
											item.isActive == 1
												? `<button class="btn btn-sm btn-danger toggle-status-btn_service" data-id="${item.id}" data-status="0">
                             <i class="bx bx-x-circle me-1"></i> Unpublish
                           </button>`
												: `<button class="btn btn-sm btn-success toggle-status-btn_service" data-id="${item.id}" data-status="1">
                             <i class="bx bx-check-circle me-1"></i> Publish
                           </button>`
										}
                  </div>
                </td>
            </tr>`;
		});
	}
	$("#serviceTableBody").html(html);
}

function renderPagination(total, currentPage, limit, search) {
	const totalPages = Math.ceil(total / limit);
	let start = Math.max(1, currentPage - 1);
	let end = Math.min(start + 2, totalPages);

	if (end - start < 2) start = Math.max(1, end - 2);

	let html = "";

	if (currentPage > 1) {
		html += `<li class="page-item"><a class="page-link" href="javascript:;" onclick="loadServices(${
			currentPage - 1
		}, '${search}')">Previous</a></li>`;
	}

	for (let i = start; i <= end; i++) {
		html += `<li class="page-item ${i === currentPage ? "active" : ""}">
                    <a class="page-link" href="javascript:;" onclick="loadServices(${i}, '${search}')">${i}</a>
                </li>`;
	}

	if (currentPage < totalPages) {
		html += `<li class="page-item"><a class="page-link" href="javascript:;" onclick="loadServices(${
			currentPage + 1
		}, '${search}')">Next</a></li>`;
	}

	$(".pagination").html(html);
}
$(document).ready(function () {
	$("#categorySelect").on("change", function () {
		let categoryId = $(this).val();

		if (categoryId) {
			$.ajax({
				url: site_url + "provider/profile/get_subcategories",
				type: "POST",
				data: { category_id: categoryId },
				dataType: "json",
				success: function (data) {
					if (data.length > 0) {
						let options = '<option value="">-- Select Subcategory --</option>';
						$.each(data, function (i, subcat) {
							options += `<option value="${subcat.id}">${subcat.title}</option>`;
						});
						$("#subcategorySelect").html(options);
						$("#subcategoryWrapper").show();
					} else {
						$("#subcategoryWrapper").hide();
						$("#subcategorySelect").html("");
					}
				},
			});
		} else {
			$("#subcategoryWrapper").hide();
			$("#subcategorySelect").html("");
		}
	});
});
