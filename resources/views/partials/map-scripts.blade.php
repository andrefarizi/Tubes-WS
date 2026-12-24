{{-- Komponen peta bersama: Google Maps + peta cadangan otomatis --}}
<script>
  window.WT_CONFIG = {
    googleKey: @json(config('maps.google_api_key')),
    geocodeUrl: @json(url('/maps/geocode')),
    routeUrl: @json(url('/maps/route')),
  };
</script>
<script src="{{ asset('js/wheeltrack-map.js') }}?v={{ filemtime(public_path('js/wheeltrack-map.js')) }}"></script>
