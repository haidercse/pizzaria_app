{{-- @once: kono page e bhul kore duibar include holeo script ekbar-i load hobe (duibar hole sidebar submenu khule-bondho hoye jay) --}}
@once
<!-- ================= Core JS ================= -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('admin/assets/js/popper.min.js') }}"></script>
<script src="{{ asset('admin/assets/js/bootstrap.min.js') }}"></script>

<!-- ================= DataTables ================= -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>

<!-- ================= Select2 ================= -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- ================= Other Plugins ================= -->
<script src="{{ asset('admin/assets/js/owl.carousel.min.js') }}"></script>
<script src="{{ asset('admin/assets/js/metisMenu.min.js') }}"></script>
<script src="{{ asset('admin/assets/js/jquery.slimscroll.min.js') }}"></script>
<script src="{{ asset('admin/assets/js/jquery.slicknav.min.js') }}"></script>

<!-- ================= Charts ================= -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.2/Chart.min.js"></script>
{{-- Highcharts kono page e use hoy na; duibar load hole "Highcharts error #16" dito, tai bad.
<script src="https://code.highcharts.com/highcharts.js"></script>
<script src="https://code.highcharts.com/modules/exporting.js"></script>
<script src="https://code.highcharts.com/modules/export-data.js"></script>
<script src="https://code.highcharts.com/modules/accessibility.js"></script>
--}}
<script src="https://cdn.zingchart.com/zingchart.min.js"></script>
<script>
    zingchart.MODULESDIR = "https://cdn.zingchart.com/modules/";
    ZC.LICENSE = ["569d52cefae586f634c54f86dc99e6a9", "ee6b7db5b51705a13dc2339db3edaf6d"];
</script>

<!-- ================= Summernote ================= -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote.min.js"></script>

<!-- ================= Custom Plugins & Scripts ================= -->
<script src="{{ asset('admin/assets/js/plugins.js') }}"></script>
<script src="{{ asset('admin/assets/js/scripts.js') }}"></script>

<!-- ================= Init Scripts ================= -->
<script>
    // Preloader failsafe: kono CDN file (chart / font) deri korle ba script e error hole
    // page jeno "loading" e atke na thake. DOM ready er 1.5s por, ba sorbochcho 6s e soriye dey.
    (function () {
        function hidePreloader() {
            var p = document.getElementById('preloader');
            if (p) { p.style.transition = 'opacity .3s'; p.style.opacity = '0'; setTimeout(function () { p.remove(); }, 350); }
        }
        document.addEventListener('DOMContentLoaded', function () { setTimeout(hidePreloader, 1500); });
        if (document.readyState !== 'loading') setTimeout(hidePreloader, 1500);
        setTimeout(hidePreloader, 6000);
    })();
</script>
<script>
    $(document).ready(function() {
        // ✅ DataTable
        if ($.fn.DataTable.isDataTable('#dataTable')) {
            $('#dataTable').DataTable().destroy();
        }
        $('#dataTable').DataTable();

        // ✅ Select2
        $('.select2').select2({
            tags: true,
            placeholder: 'Select or type a group name',
            allowClear: true
        });
    });
</script>
@endonce
