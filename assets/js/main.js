/* SkillsConnect Ghana Shared Interactivity */

$(document).ready(function() {
  // 1. Password Visibility Eye Toggle
  $(document).on('click', '.password-toggle-btn', function() {
    const targetId = $(this).attr('data-target');
    const $input = $('#' + targetId);
    const $icon = $(this).find('i');
    
    if ($input.attr('type') === 'password') {
      $input.attr('type', 'text');
      $icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
      $input.attr('type', 'password');
      $icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
  });

  // 2. Character Counter for Short Bio
  $(document).on('input', '#shortBio', function() {
    const maxLength = 300;
    const currentLength = $(this).val().length;
    $('#bioCharCounter').text(currentLength + ' / ' + maxLength + ' characters');
    
    if (currentLength > maxLength) {
      $('#bioCharCounter').addClass('text-danger');
    } else {
      $('#bioCharCounter').removeClass('text-danger');
    }
  });

  // 3. Tab Toggling for Customer/Service Provider Registration Form
  $('#customer-tab-btn').on('click', function() {
    $('.form-tab-btn').removeClass('active');
    $(this).addClass('active');
    $('#user_role_input').val('customer');
    $('#artisan-fields-section').slideUp();
    $('.provider-required-input').removeAttr('required');
  });

  $('#provider-tab-btn').on('click', function() {
    $('.form-tab-btn').removeClass('active');
    $(this).addClass('active');
    $('#user_role_input').val('artisan');
    $('#artisan-fields-section').slideDown();
    $('.provider-required-input').attr('required', 'required');
  });

  // 4. Save Artisan AJAX / Toggle Interactivity
  $(document).on('click', '.save-artisan-btn', function(e) {
    e.preventDefault();
    const $btn = $(this);
    const artisanId = $btn.attr('data-artisan-id');
    const isSaved = $btn.hasClass('saved');
    
    // Simulate AJAX or do actual API call
    $.ajax({
      url: '/api/artisans/save',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ artisan_id: artisanId, save: !isSaved }),
      success: function(response) {
        if (response.success) {
          if (isSaved) {
            $btn.removeClass('saved btn-warning').addClass('btn-outline-warning').html('<i class="fa-regular fa-bookmark me-1"></i> Save Artisan');
          } else {
            $btn.addClass('saved btn-warning').removeClass('btn-outline-warning').html('<i class="fa-solid fa-bookmark me-1"></i> Saved');
          }
        }
      },
      error: function() {
        // Fallback visual simulation if API isn't immediately reachable
        if (isSaved) {
          $btn.removeClass('saved btn-warning').addClass('btn-outline-warning').html('<i class="fa-regular fa-bookmark me-1"></i> Save Artisan');
        } else {
          $btn.addClass('saved btn-warning').removeClass('btn-outline-warning').html('<i class="fa-solid fa-bookmark me-1"></i> Saved');
        }
      }
    });
  });

  // 5. Client-Side Registration and Login Validation Checks
  $('form.needs-validation').on('submit', function(event) {
    const form = this;
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
    }
    $(form).addClass('was-validated');
  });

  // 6. Mobile Offcanvas / Sidebar Toggle for Dashboards
  $(document).on('click', '#mobile-sidebar-toggle', function() {
    $('.dashboard-sidebar').toggleClass('show-mobile');
  });

  // 7. Dynamic District Population Helper (Simulating Ghana districts based on selected region)
  const regionDistricts = {
    'Greater Accra': ['Accra Metropolitan', 'Tema Metropolitan', 'Ga East', 'Ga West', 'Adentan', 'La Nkwantanang-Madina'],
    'Ashanti': ['Kumasi Metropolitan', 'Obuasi Municipal', 'Mampong Municipal', 'Atwima Nwabiagya', 'Ejisu-Juaben'],
    'Western': ['Sekondi-Takoradi Metropolitan', 'Tarkwa-Nsuaem Municipal', 'Nzema East', 'Wassa West'],
    'Eastern': ['New Juaben Municipal (Koforidua)', 'Nkawkaw', 'Suhum', 'Nsawam', 'Akropong'],
    'Central': ['Cape Coast Metropolitan', 'Winneba', 'Kasoa (Awutu Senya East)', 'Mfantsiman'],
    'Northern': ['Tamale Metropolitan', 'Savelugu', 'Yendi', 'Gushiegu'],
    'Volta': ['Ho Municipal', 'Keta', 'Hohoe', 'Aflao'],
    'Upper East': ['Bolgatanga Municipal', 'Bawku', 'Navrongo'],
    'Upper West': ['Wa Municipal', 'Jirapa', 'Lawra'],
    'Bono': ['Sunyani Municipal', 'Berekum', 'Dormaa Ahenkro'],
    'Bono East': ['Techiman Municipal', 'Kintampo', 'Nkoranza'],
    'Ahafo': ['Goaso', 'Duayaw Nkwanta', 'Bechem'],
    'Oti': ['Dambai', 'Nkwanta', 'Jasikan'],
    'North East': ['Nalerigu', 'Walewale', 'Gambaga'],
    'Savannah': ['Damongo', 'Salaga', 'Bole'],
    'Western North': ['Wiawso Municipal', 'Bibiani', 'Enchi']
  };

  $(document).on('change', '#regionSelect', function() {
    const selectedRegion = $(this).val();
    const $districtSelect = $('#districtSelect');
    
    if ($districtSelect.length > 0 && selectedRegion && regionDistricts[selectedRegion]) {
      // If district is a select, populate it. If it's a text input, we can offer suggestions or leave it.
      if ($districtSelect.is('select')) {
        $districtSelect.empty().append('<option value="">Choose District...</option>');
        regionDistricts[selectedRegion].forEach(function(district) {
          $districtSelect.append($('<option>', {
            value: district,
            text: district
          }));
        });
      }
    }
  });
});
