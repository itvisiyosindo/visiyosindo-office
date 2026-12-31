<!-- Vendor -->
<script src="<?= base_url('assets/') ?>vendor/jquery/jquery.js"></script>
<script src="<?= base_url('assets/') ?>vendor/jquery-browser-mobile/jquery.browser.mobile.js"></script>
<script src="<?= base_url('assets/') ?>vendor/jquery-cookie/jquery.cookie.js"></script>
<script src="<?= base_url('assets/') ?>vendor/popper/umd/popper.min.js"></script>
<script src="<?= base_url('assets/') ?>vendor/bootstrap/js/bootstrap.js"></script>
<script src="<?= base_url('assets/') ?>vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
<script src="<?= base_url('assets/') ?>vendor/common/common.js"></script>
<script src="<?= base_url('assets/') ?>vendor/nanoscroller/nanoscroller.js"></script>
<script src="<?= base_url('assets/') ?>vendor/magnific-popup/jquery.magnific-popup.js"></script>
<script src="<?= base_url('assets/') ?>vendor/jquery-placeholder/jquery.placeholder.js"></script>

<!-- Specific Page Vendor -->
<script src="<?= base_url('assets/') ?>vendor/jquery-ui/jquery-ui.js"></script>
<script src="<?= base_url('assets/') ?>vendor/jqueryui-touch-punch/jquery.ui.touch-punch.js"></script>
<script src="<?= base_url('assets/') ?>vendor/jquery-validation/jquery.validate.js"></script>
<script src="<?= base_url('assets/') ?>vendor/select2/js/select2.js"></script>
<script src="<?= base_url('assets/') ?>vendor/dropzone/dropzone.js"></script>
<script src="<?= base_url('assets/') ?>vendor/pnotify/pnotify.custom.js"></script>
<script src="<?= base_url('assets/') ?>vendor/datatables/media/js/jquery.dataTables.min.js"></script>
<script src="<?= base_url('assets/') ?>vendor/datatables/media/js/dataTables.bootstrap4.min.js"></script>
<script src="<?= base_url('assets/') ?>js/global.js?v=<?= @filemtime(FCPATH . 'assets/js/global.js') ?: 1 ?>"></script>
<script src="<?= base_url('assets/') ?>js/jquery.mask.min.js"></script>
<script src="<?= base_url('assets/') ?>js/table2excel.min.js"></script>
<script src="<?= base_url('assets/') ?>/js/sweetalert2/sweetalert2.min.js"></script>
<script src="<?= base_url('assets/') ?>/js/chart/chart.min.js"></script>
<script src="<?= base_url('assets/') ?>/js/ckeditor/ckeditor.js"></script>
<script src="<?= base_url('assets/') ?>/js/croppie/croppie.js"></script>

<!--(remove-empty-lines-end)-->

<!-- Theme Base, Components and Settings -->
<script src="<?= base_url('assets/') ?>js/theme.js"></script>


<!-- Theme Initialization Files -->
<script src="<?= base_url('assets/') ?>js/theme.init.js"></script>

<input type="hidden" name="token" value="<?= $this->security->get_csrf_hash() ?>">

<script>
    let token = $('input[name=token]').val()
    if (typeof localStorage !== 'undefined') {
        if (localStorage.getItem('sidebar-left-position') !== null) {
            var initialPosition = localStorage.getItem('sidebar-left-position'),
                sidebarLeft = document.querySelector('#sidebar-left .nano-content');
            if (sidebarLeft) {
                sidebarLeft.scrollTop = initialPosition;
            }
        }
    }

    $(document).on('click', '.btn-resend-wa', function(e) {
        e.preventDefault();
        var url = $(this).data('url');
        var recipient = $(this).data('recipient');
        Swal.fire({
            title: 'Konfirmasi Kirim Notifikasi',
            html: '<div style="font-size: 14px; color: #475569; margin-top: 8px;">Apakah Anda ingin mengirim notifikasi kembali ke <strong style="color: #0f172a;">' + recipient + '</strong>?</div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Kirim Notifikasi',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed || result.value) {
                Swal.fire({
                    title: 'Mengirim...',
                    text: 'Mohon tunggu sebentar.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                window.location.href = url;
            }
        });
    });

    $(document).ready(function() {
        <?php if ($this->session->flashdata('success')): ?>
            Swal.fire({
                title: 'Berhasil!',
                text: '<?= addslashes($this->session->flashdata('success')) ?>',
                icon: 'success',
                confirmButtonColor: '#10b981',
                confirmButtonText: 'OK',
                timer: 3000,
                timerProgressBar: true
            });
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
            Swal.fire({
                title: 'Gagal!',
                text: '<?= addslashes($this->session->flashdata('error')) ?>',
                icon: 'error',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Tutup'
            });
        <?php endif; ?>
        <?php if ($this->session->flashdata('warning')): ?>
            Swal.fire({
                title: 'Peringatan!',
                text: '<?= addslashes($this->session->flashdata('warning')) ?>',
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        // Global Logout Confirmation Alert
        $(document).on('click', 'a[href*="auth/logout"]', function(e) {
            e.preventDefault();
            var logoutUrl = $(this).attr('href');
            Swal.fire({
                title: 'Konfirmasi Logout',
                text: 'Apakah Anda yakin ingin keluar dari sistem?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed || result.value) {
                    window.location.href = logoutUrl;
                }
            });
        });

        // Initialize Custom Animated Switch Menu Dropdown
        var $nativeSwitchSelect = $('#switch_menu');
        if ($nativeSwitchSelect.length && !$('.custom-switch-dropdown').length) {
            var $selectedOpt = $nativeSwitchSelect.find('option:selected');
            var selectedText = ($selectedOpt.length && $selectedOpt.text()) ? $selectedOpt.text() : 'Pilih Menu';
            var selectedVal = $nativeSwitchSelect.val();

            var $wrapper = $('<div class="custom-switch-dropdown"></div>');
            var $trigger = $(
                '<button type="button" class="custom-switch-trigger" aria-haspopup="true" aria-expanded="false">' +
                    '<span class="custom-switch-text">' + selectedText + '</span>' +
                    '<i class="fas fa-chevron-down custom-switch-arrow"></i>' +
                '</button>'
            );
            var $menu = $('<div class="custom-switch-menu"></div>');

            $nativeSwitchSelect.find('option').each(function() {
                var val = $(this).val();
                var text = $(this).text();
                var isSelected = $(this).is(':selected') || (val === selectedVal);
                var $item = $(
                    '<a href="' + val + '" class="custom-switch-item ' + (isSelected ? 'active' : '') + '" data-value="' + val + '">' +
                        '<span class="custom-switch-item-text">' + text + '</span>' +
                        '<i class="fas fa-check custom-switch-item-check"></i>' +
                    '</a>'
                );
                $menu.append($item);
            });

            $nativeSwitchSelect.hide().after($wrapper);
            $wrapper.append($trigger).append($menu);

            $trigger.on('click', function(e) {
                e.stopPropagation();
                var isOpen = $wrapper.hasClass('open');
                $('.custom-switch-dropdown').removeClass('open');
                if (!isOpen) {
                    $wrapper.addClass('open');
                    $trigger.attr('aria-expanded', 'true');
                } else {
                    $trigger.attr('aria-expanded', 'false');
                }
            });

            $(document).on('click', function(e) {
                if (!$wrapper.is(e.target) && $wrapper.has(e.target).length === 0) {
                    $wrapper.removeClass('open');
                    $trigger.attr('aria-expanded', 'false');
                }
            });

            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $wrapper.hasClass('open')) {
                    $wrapper.removeClass('open');
                    $trigger.attr('aria-expanded', 'false');
                }
            });
        }
    });

    // Global Approval Rejection Reason Prompt & AJAX Payload Injection
    (function() {
        // Allow SweetAlert2 inputs to keep focus when opened over a Bootstrap 4 modal
        if (typeof $ !== 'undefined' && $.fn && $.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
            var bsModalProto = $.fn.modal.Constructor.prototype;
            if (typeof bsModalProto._enforceFocus === 'function') {
                bsModalProto._enforceFocus = function() {
                    var self = this;
                    $(document)
                        .off('focusin.bs.modal')
                        .on('focusin.bs.modal', function(event) {
                            var el = self._element;
                            if (
                                el &&
                                document !== event.target &&
                                el !== event.target &&
                                !$(el).has(event.target).length &&
                                !$(event.target).closest('.swal2-container').length
                            ) {
                                el.focus();
                            }
                        });
                };
            }
        }

        var pendingDenialPrompt = false;
        var lastRejectionReason = '';
        var rejectionUrlPattern = /(ttd_tolak|ttd_update\/[^\/]+\/2\/|ttd_approval\/2\/|update_tolak|updateCro3|updateTolak)/i;

        document.addEventListener('click', function(e) {
            if (e.target && e.target.closest && e.target.closest('.btn-denial, .btn-denial1')) {
                pendingDenialPrompt = true;
                lastRejectionReason = '';
                setTimeout(function() {
                    pendingDenialPrompt = false;
                }, 0);
            }
        }, true);

        if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
            var origSwalFire = Swal.fire.bind(Swal);
            Swal.fire = function() {
                var args = Array.prototype.slice.call(arguments);
                var opts = args[0];
                if (pendingDenialPrompt && opts && typeof opts === 'object' && !opts.input) {
                    pendingDenialPrompt = false;
                    var enhanced = $.extend({}, opts, {
                        icon: 'warning',
                        text: opts.text || 'Catatan alasan penolakan wajib diisi untuk transparansi dan evaluasi.',
                        input: 'textarea',
                        inputPlaceholder: 'Tuliskan catatan alasan penolakan di sini...',
                        inputAttributes: {
                            'aria-label': 'Catatan alasan penolakan',
                            rows: 3
                        },
                        confirmButtonColor: opts.confirmButtonColor || '#d33',
                        confirmButtonText: opts.confirmButtonText === 'Ya' ? 'Tolak' : (opts.confirmButtonText || 'Tolak'),
                        cancelButtonText: opts.cancelButtonText === 'Tidak' ? 'Batal' : (opts.cancelButtonText || 'Batal'),
                        inputValidator: function(value) {
                            if (!value || !String(value).trim()) {
                                return 'Catatan alasan penolakan wajib diisi!';
                            }
                        }
                    });
                    args[0] = enhanced;
                    return origSwalFire.apply(Swal, args).then(function(result) {
                        if (result && result.value && typeof result.value === 'string') {
                            lastRejectionReason = result.value.trim();
                        } else {
                            lastRejectionReason = '';
                        }
                        return result;
                    });
                }
                return origSwalFire.apply(Swal, args);
            };
        }

        if (typeof $ !== 'undefined' && typeof $.ajaxPrefilter === 'function') {
            $.ajaxPrefilter(function(options) {
                if (!lastRejectionReason) return;
                var method = String(options.type || options.method || 'GET').toUpperCase();
                if (method !== 'POST' || !rejectionUrlPattern.test(String(options.url || ''))) return;

                var reason = lastRejectionReason;
                lastRejectionReason = '';

                if (typeof FormData !== 'undefined' && options.data instanceof FormData) {
                    if (!options.data.has('alasan')) options.data.append('alasan', reason);
                    if (!options.data.has('alasan_penolakan')) options.data.append('alasan_penolakan', reason);
                } else if (typeof options.data === 'string') {
                    var encoded = encodeURIComponent(reason);
                    if (options.data.indexOf('alasan=') === -1) {
                        options.data += (options.data ? '&' : '') + 'alasan=' + encoded;
                    }
                    if (options.data.indexOf('alasan_penolakan=') === -1) {
                        options.data += (options.data ? '&' : '') + 'alasan_penolakan=' + encoded;
                    }
                } else {
                    var encodedVal = encodeURIComponent(reason);
                    options.data = 'alasan=' + encodedVal + '&alasan_penolakan=' + encodedVal;
                }
            });
        }
    })();
</script>