@extends('layouts.app')
@section('title','Analitik & Tren')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush
@section('content')
<div class="max-w-[1500px] mx-auto px-5 py-8">
  <div class="flex flex-wrap items-end justify-between gap-3"><div><div class="text-xs font-bold text-sky-600">SMART ENVIRONMENT</div><h1 class="mt-1 text-2xl font-black">Analitik Curah Hujan &amp; Historis Banjir</h1></div><select id="filterWilayah" onchange="muatAnalitik()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold"><option value="ALL">Semua Wilayah</option></select></div>
  <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><canvas id="chartTren" class="h-[380px] w-full"></canvas></div>
  <div class="mt-5 grid lg:grid-cols-[1fr_.8fr] gap-5">
    <section class="rounded-2xl border border-slate-200 bg-white p-4"><div class="flex items-center gap-2"><button id="playRain" onclick="togglePlay()" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white">Play</button><input id="rainSlider" type="range" min="0" value="0" class="flex-1"><select id="rainScale" onchange="muatChoropleth()" class="rounded-lg border px-2 py-2 text-[10px] font-bold"><option value="fixed">Skala Tetap</option><option value="quantile">Kuantil</option></select></div><div id="miniRain" class="mt-3 h-[420px] rounded-xl border border-slate-100"></div></section>
    <section class="rounded-2xl border border-slate-200 bg-white p-4"><h2 class="font-extrabold">Ranking Tingkat Siaga Kecamatan</h2><div id="rankingSiaga" class="mt-3 max-h-[420px] overflow-y-auto scroll-slim space-y-2"></div></section>
  </div>
</div>
@endsection
@push('scripts')
<script>
let chartRain=null,miniRain=L.map('miniRain').setView([-5.425,105.265],11),rainLayer=null,rainTimer=null,periodes=[];
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(miniRain);
async function muatAnalitik(){const kec=document.getElementById('filterWilayah').value;const d=await fetchJsonSafe('/api/curah-hujan/tren?kecamatan='+encodeURIComponent(kec));if(chartRain)chartRain.destroy();chartRain=new Chart(document.getElementById('chartTren'),{data:{labels:d.labels||[],datasets:[{type:'bar',label:'Curah Hujan (mm/bulan)',data:d.curah_hujan_avg||[],backgroundColor:'#38bdf8',yAxisID:'y'},{type:'line',label:'Kejadian Banjir Terverifikasi',data:d.kejadian_banjir||[],borderColor:'#ef4444',backgroundColor:'#ef4444',yAxisID:'y1',tension:.25}]},options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true},y1:{position:'right',beginAtZero:true}}}});muatRanking()}
async function isiWilayah(){const d=await fetchJsonSafe('/api/curah-hujan');const s=document.getElementById('filterWilayah');const kec=[...new Set((d.features||[]).map(f=>f.properties.nama_kecamatan))].sort();s.innerHTML='<option value="ALL">Semua Wilayah</option>'+kec.map(k=>`<option>${k}</option>`).join('')}
async function muatRanking(){const d=await fetchJsonSafe('/api/early-warning');const rows=(d.wilayah||[]).sort((a,b)=>['AWAS','SIAGA','WASPADA','NORMAL'].indexOf(a.status)-['AWAS','SIAGA','WASPADA','NORMAL'].indexOf(b.status)||b.curah_hujan_mm-a.curah_hujan_mm);const color={AWAS:'bg-red-600 text-white',SIAGA:'bg-amber-500 text-white',WASPADA:'bg-yellow-100 text-yellow-800',NORMAL:'bg-emerald-100 text-emerald-800'};document.getElementById('rankingSiaga').innerHTML=rows.map((r,i)=>`<div class="flex items-center gap-3 rounded-xl border border-slate-200 p-3"><b class="w-6 text-xs text-slate-400">${i+1}</b><div class="flex-1"><b class="text-xs">${r.nama_kecamatan}</b><div class="text-[10px] text-slate-500">${r.curah_hujan_mm} mm • ${r.banjir_aktif} kejadian aktif</div></div><span class="rounded-full px-2 py-1 text-[9px] font-bold ${color[r.status]}">${r.status}</span></div>`).join('')}
async function muatPeriodeRain(){const d=await fetchJsonSafe('/api/curah-hujan');periodes=d.periodes||[];const slider=document.getElementById('rainSlider');slider.max=Math.max(0,periodes.length-1);slider.value=periodes.length-1;slider.oninput=()=>muatChoropleth();muatChoropleth()}
async function muatChoropleth(){const idx=+document.getElementById('rainSlider').value;const p=periodes[idx]||'';const d=await fetchJsonSafe('/api/curah-hujan?periode='+encodeURIComponent(p));if(rainLayer)miniRain.removeLayer(rainLayer);const vals=(d.features||[]).map(f=>f.properties.curah_hujan_mm||0),mx=Math.max(...vals,1);const fixed=document.getElementById('rainScale').value==='fixed';rainLayer=L.geoJSON(d,{style:f=>{const v=f.properties.curah_hujan_mm||0;let c=v>=300?'#dc2626':v>=250?'#f59e0b':v>=175?'#facc15':'#10b981';if(!fixed){const q=vals.filter(x=>x>0).sort((a,b)=>a-b)[Math.floor(vals.length*.75)]||mx;c=v>=q?'#dc2626':v>=mx*.5?'#f59e0b':'#10b981'}return{color:'#fff',weight:1,fillColor:c,fillOpacity:.72}},onEachFeature:(f,l)=>l.bindPopup(`<b>${f.properties.nama_kecamatan}</b><br>${f.properties.curah_hujan_mm} mm • ${p}`)}).addTo(miniRain);setTimeout(()=>miniRain.invalidateSize(),100)}
function togglePlay(){const b=document.getElementById('playRain');if(rainTimer){clearInterval(rainTimer);rainTimer=null;b.textContent='Play';return}b.textContent='Pause';rainTimer=setInterval(()=>{const s=document.getElementById('rainSlider');let v=+s.value+1;if(v>+s.max)v=0;s.value=v;muatChoropleth()},1000)}
window.addEventListener('admin-auth-changed',()=>{if(!authState.isAdmin)window.location.href='/'});
window.addEventListener('resize',()=>{if(chartRain)chartRain.resize();miniRain.invalidateSize()});
(async()=>{await isiWilayah();await muatAnalitik();await muatPeriodeRain();})();
</script>
@endpush
