/**
 * split.js — Halaman Buat Laporan PDF
 * Parse Excel di browser via SheetJS, render pratinjau HTML,
 * kirim ke server untuk generate PDF via mPDF.
 */
(function () {
    // Hanya jalan di halaman PDF (bundle app.js memuat word.js & split.js sekaligus; keduanya memakai id btnPreview).
    if (!document.getElementById("btnPreview") || !document.getElementById("btnDownloadPdf")) return;

    /* ─── SheetJS CDN ─── */
    function loadSheetJS(cb) {
        if (window.XLSX) { cb(); return; }
        var s = document.createElement("script");
        s.src = "https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js";
        s.onload = cb;
        document.head.appendChild(s);
    }

    /* ─── State ─── */
    var state = {
        tangkarData: null, laporData: null,
        tangkarDetailData: [], laporDetailData: [],
        jenis: "", periodeLabel: "", narasi: "", tahun: "",
        namaLaporan: "", namaTtd: "", nipTtd: "", pangkat: "",
    };

    var tangkarDetailFiles = [];
    var laporDetailFiles   = [];

    /* ─── Periode ─── */
    var BULAN_LABEL = ["","Januari","Februari","Maret","April","Mei","Juni",
                       "Juli","Agustus","September","Oktober","November","Desember"];

    var selJenis     = document.getElementById("selectJenis");
    var selBulan     = document.getElementById("selectBulan");
    var inpTahunBul  = document.getElementById("inputTahunBulanan");
    var inpTahunSem  = document.getElementById("inputTahunSemester");
    var inpTahunTah  = document.getElementById("inputTahunTahunan");
    var lblSemester  = document.getElementById("labelRentangSemester");
    var periodeBulEl = document.getElementById("periodeBulanan");
    var periodeSemEl = document.getElementById("periodeSemester");
    var periodeTahEl = document.getElementById("periodeTahunan");
    var inpNama      = document.getElementById("inputNamaLaporan");
    var inpNamaTtd   = document.getElementById("inputNamaTtd");
    var inpNipTtd    = document.getElementById("inputNipTtd");
    var inpPangkat   = document.getElementById("inputPangkat");
    var fileTangkar  = document.getElementById("fileTangkar");
    var fileLapor    = document.getElementById("fileLapor");
    var btnPreview   = document.getElementById("btnPreview");
    var btnDlPdf     = document.getElementById("btnDownloadPdf");
    var previewContent    = document.getElementById("previewContent");
    var previewPlaceholder= document.getElementById("previewPlaceholder");
    var previewStatus     = document.getElementById("previewStatus");
    var parseError        = document.getElementById("parseError");
    var parseErrorMsg     = document.getElementById("parseErrorMsg");
    var loadingOverlay    = document.getElementById("loadingOverlay");
    var loadingMsg        = document.getElementById("loadingMsg");

    /* ─── Show/hide periode ─── */
    function onJenisChange() {
        [periodeBulEl, periodeSemEl, periodeTahEl].forEach(function(el){ el.classList.add("d-none"); });
        var j = selJenis.value;
        if      (j === "bulanan")  { periodeBulEl.classList.remove("d-none"); }
        else if (j === "semester1"){ if(lblSemester) lblSemester.textContent="Januari \u2013 Juni";   periodeSemEl.classList.remove("d-none"); }
        else if (j === "semester2"){ if(lblSemester) lblSemester.textContent="Juli \u2013 Desember";  periodeSemEl.classList.remove("d-none"); }
        else if (j === "tahunan")  { periodeTahEl.classList.remove("d-none"); }
        checkReady();
    }
    selJenis.addEventListener("change", onJenisChange);

    function buildPeriode() {
        var j = selJenis.value;
        if (!j) return null;
        if (j === "bulanan") {
            var bv = selBulan ? selBulan.value : "";
            var th = inpTahunBul ? inpTahunBul.value.trim() : "";
            if (!bv || th.length !== 4) return null;
            var bl = BULAN_LABEL[parseInt(bv, 10)];
            return { jenis:"bulanan", periodeLabel:"BULAN "+bl.toUpperCase()+" "+th,
                     narasi:"Bulan "+bl+" "+th, tahun:th };
        }
        if (j === "semester1" || j === "semester2") {
            var th = inpTahunSem ? inpTahunSem.value.trim() : "";
            if (th.length !== 4) return null;
            var isSem1 = j === "semester1";
            return {
                jenis: j,
                periodeLabel: (isSem1?"SEMESTER I (JANUARI - JUNI)":"SEMESTER II (JULI - DESEMBER)")+" "+th,
                narasi: (isSem1?"Semester I":"Semester II")+" Tahun "+th
                       +" ("+(isSem1?"Januari - Juni":"Juli - Desember")+")",
                tahun: th
            };
        }
        if (j === "tahunan") {
            var th = inpTahunTah ? inpTahunTah.value.trim() : "";
            if (th.length !== 4) return null;
            return { jenis:"tahunan", periodeLabel:"TAHUN "+th, narasi:"Tahun "+th, tahun:th };
        }
        return null;
    }

    /* ─── Single upload zone ─── */
    function bindSingleZone(zoneId, inputId, nameId) {
        var zone = document.getElementById(zoneId);
        var inp  = document.getElementById(inputId);
        var nameEl = document.getElementById(nameId);
        if (!zone || !inp) return;
        zone.addEventListener("click", function(e){ if(e.target.tagName!=="INPUT") inp.click(); });
        zone.addEventListener("dragover",  function(e){ e.preventDefault(); zone.classList.add("dragover"); });
        zone.addEventListener("dragleave", function(){ zone.classList.remove("dragover"); });
        zone.addEventListener("drop", function(e){
            e.preventDefault(); zone.classList.remove("dragover");
            var f = e.dataTransfer.files[0];
            if(f) setSingle(inp, zone, nameEl, f);
        });
        inp.addEventListener("change", function(){ if(this.files[0]) setSingle(inp, zone, nameEl, this.files[0]); });
    }
    function setSingle(inp, zone, nameEl, file) {
        if(!file.name.match(/\.(xlsx|xls)$/i)){ showErr("File harus .xlsx atau .xls"); return; }
        if(file.size > 5*1024*1024){ showErr("Ukuran file maks. 5 MB"); return; }
        hideErr();
        var dt = new DataTransfer(); dt.items.add(file); inp.files = dt.files;
        zone.classList.add("has-file");
        zone.querySelector(".upload-zone-icon i").className = "fa-solid fa-file-check";
        zone.querySelector(".upload-zone-text").textContent = "File dipilih";
        nameEl.innerHTML = '<i class="fa-solid fa-check-circle"></i> '+file.name;
        nameEl.classList.remove("d-none");
        checkReady();
    }
    bindSingleZone("dropZoneTangkar","fileTangkar","nameTangkar");
    bindSingleZone("dropZoneLapor",  "fileLapor",  "nameLapor");

    /* ─── Multi file ─── */
    function bindMulti(btnId, inputId, list, containerId) {
        var btn = document.getElementById(btnId);
        var inp = document.getElementById(inputId);
        var cont = document.getElementById(containerId);
        if(!btn||!inp||!cont) return;
        btn.addEventListener("click", function(e){ if(e.target!==inp) inp.click(); });
        inp.addEventListener("change", function(){
            Array.from(this.files).forEach(function(f){
                if(!f.name.match(/\.(xlsx|xls)$/i)){ showErr("File harus .xlsx atau .xls"); return; }
                if(f.size>5*1024*1024){ showErr("Maks. 5 MB per file"); return; }
                if(list.find(function(x){ return x.name===f.name; })) return;
                list.push(f);
                addChip(cont, f.name, list);
            });
            inp.value = "";
            checkReady();
        });
    }
    function addChip(cont, name, list) {
        var chip = document.createElement("div");
        chip.className = "file-chip";
        chip.innerHTML = '<i class="fa-solid fa-file-excel" style="flex-shrink:0;font-size:.8rem;"></i>'
            +'<span title="'+name+'">'+name+'</span>'
            +'<button type="button" class="file-chip-remove"><i class="fa-solid fa-xmark"></i></button>';
        chip.querySelector(".file-chip-remove").addEventListener("click", function(){
            var idx = list.findIndex(function(f){ return f.name===name; });
            if(idx>-1) list.splice(idx,1);
            chip.remove(); checkReady();
        });
        cont.appendChild(chip);
    }
    bindMulti("btnAddTangkarDetail","fileTangkarDetail",tangkarDetailFiles,"multiDropTangkar");
    bindMulti("btnAddLaporDetail",  "fileLaporDetail",  laporDetailFiles,  "multiDropLapor");

    /* ─── Ready check ─── */
    function checkReady() {
        var ok = !!buildPeriode()
            && inpNama.value.trim().length > 0
            && fileTangkar.files && fileTangkar.files.length > 0
            && fileLapor.files   && fileLapor.files.length   > 0;
        btnPreview.disabled = !ok;
    }
    [inpNama, inpTahunBul, inpTahunSem, inpTahunTah].forEach(function(el){
        if(el) el.addEventListener("input", checkReady);
    });
    if(selBulan) selBulan.addEventListener("change", checkReady);

    /* ─── Error ─── */
    function showErr(msg){ parseErrorMsg.textContent=msg; parseError.classList.remove("d-none"); }
    function hideErr()   { parseError.classList.add("d-none"); }

    /* ─── Baca file ─── */
    function readFile(file) {
        return new Promise(function(res,rej){
            var r = new FileReader();
            r.onload = function(e){ res(e.target.result); };
            r.onerror = rej;
            r.readAsArrayBuffer(file);
        });
    }
    function parseWb(ab){ return XLSX.read(new Uint8Array(ab),{type:"array"}); }

    /* ─── Parse Tangkar ─── */
    function parseTangkar(wb) {
        var sheet = wb.Sheets[wb.SheetNames[0]];
        var rows  = XLSX.utils.sheet_to_json(sheet,{header:1,defval:""});
        var hi = -1;
        for(var i=0;i<Math.min(rows.length,10);i++){
            var a=String(rows[i][0]||"").toLowerCase().trim();
            var b=String(rows[i][1]||"").toLowerCase().trim();
            if((a==="no"||a==="#")&&(b.includes("opd")||b.includes("unit")||b.includes("instansi"))){hi=i;break;}
        }
        if(hi===-1){
            for(var i=0;i<Math.min(rows.length,10);i++){
                if(String(rows[i][0]||"").trim()==="1"&&!isNaN(parseFloat(rows[i][2]))){hi=i-1;break;}
            }
        }
        var ds=Math.max(hi+1,1), res=[], no=1;
        for(var i=ds;i<rows.length;i++){
            var b=String(rows[i][1]||"").trim();
            if(!b||b.toLowerCase().includes("total")) continue;
            var total=parseFloat(rows[i][2])||0;
            if(total===0) continue;
            var menunggu=parseFloat(rows[i][3])||0, proses=parseFloat(rows[i][4])||0, selesai=parseFloat(rows[i][5])||0;
            res.push({no:no++,opd:b,total:total,menunggu:menunggu,proses:proses,selesai:selesai,
                      persen:Math.round((selesai/total)*100)});
        }
        return res;
    }

    /* ─── Parse LAPOR ─── */
    function parseLapor(wb) {
        var sheet = wb.Sheets[wb.SheetNames[0]];
        var rows  = XLSX.utils.sheet_to_json(sheet,{header:1,defval:""});
        var hi = -1;
        for(var i=0;i<Math.min(rows.length,5);i++){
            var b=String(rows[i][1]||"").toLowerCase().trim();
            if(b.includes("unit")||b.includes("opd")||b.includes("instansi")){hi=i;break;}
        }
        if(hi===-1) hi=0;
        var res=[], no=1;
        for(var i=hi+1;i<rows.length;i++){
            var b=String(rows[i][1]||"").trim();
            if(!b||b.toLowerCase().includes("total")) continue;
            var total=parseFloat(rows[i][2])||0;
            if(total===0) continue;
            var belum=parseFloat(rows[i][3])||0, proses=parseFloat(rows[i][4])||0, selesai=parseFloat(rows[i][5])||0;
            res.push({no:no++,unit:b,total:total,belum:belum,proses:proses,selesai:selesai,
                      persen:Math.round((selesai/total)*100)});
        }
        return res;
    }

    /* ─── Parse detail per instansi ─── */
    function parseDetail(wb, fileName) {
        var sheet  = wb.Sheets[wb.SheetNames[0]];
        var allRows= XLSX.utils.sheet_to_json(sheet,{header:1,defval:""});
        var instansi = fileName.replace(/\.(xlsx|xls)$/i,"").replace(/_/g," ");
        var dataStart = 0;
        for(var i=0;i<Math.min(allRows.length,8);i++){
            var a=String(allRows[i][0]||"").trim();
            var b=String(allRows[i][1]||"").trim();
            var al=a.toLowerCase(), bl=b.toLowerCase();
            if((al.includes("kategori")||al.includes("jenis")||al==="row labels")&&
               (bl.includes("jumlah")||bl.includes("count")||bl.includes("total"))){dataStart=i+1;break;}
            if(a.length>8&&b===""&&isNaN(parseFloat(b))&&i<4){instansi=a;dataStart=i+1;}
        }
        var rows=[], totalVal=0;
        for(var i=dataStart;i<allRows.length;i++){
            var kat=String(allRows[i][0]||"").trim();
            var jml=parseFloat(allRows[i][1])||0;
            if(!kat||kat.toLowerCase().includes("total")||kat.toLowerCase().includes("grand total")){
                if(jml>0) totalVal=jml; continue;
            }
            if(jml<=0) continue;
            rows.push({kategori:kat,jumlah:jml});
        }
        if(totalVal===0) totalVal=rows.reduce(function(s,r){return s+r.jumlah;},0);
        return {instansi:instansi,rows:rows,total:totalVal};
    }

    /* ─── Terbilang ─── */
    function terbilang(n) {
        n=Math.round(n);
        if(n===0) return "Nol";
        var s=["","Satu","Dua","Tiga","Empat","Lima","Enam","Tujuh","Delapan","Sembilan","Sepuluh",
               "Sebelas","Dua Belas","Tiga Belas","Empat Belas","Lima Belas","Enam Belas",
               "Tujuh Belas","Delapan Belas","Sembilan Belas"];
        function b(x){
            if(x<20) return s[x];
            if(x<100){var t=Math.floor(x/10),u=x%10;return["","","Dua Puluh","Tiga Puluh","Empat Puluh","Lima Puluh","Enam Puluh","Tujuh Puluh","Delapan Puluh","Sembilan Puluh"][t]+(u?" "+s[u]:"");}
            if(x<1000){var h=Math.floor(x/100);return(h===1?"Seratus":s[h]+" Ratus")+(x%100?" "+b(x%100):"");}
            if(x<1e6){var r=Math.floor(x/1000);return(r===1?"Seribu":b(r)+" Ribu")+(x%1000?" "+b(x%1000):"");}
            if(x<1e9){var j=Math.floor(x/1e6);return b(j)+" Juta"+(x%1e6?" "+b(x%1e6):"");}
            return x.toString();
        }
        return b(n);
    }

    /* ─── Render pratinjau ─── */
    function renderPreview(tangkar, lapor, tDetails, lDetails, cfg) {
        var pl=cfg.periodeLabel, nr=cfg.narasi, th=cfg.tahun;
        var namaTtd=cfg.namaTtd||"\u2014", nip=cfg.nipTtd||"\u2014", pangkat=cfg.pangkat||"\u2014";

        var totT=tangkar.reduce(function(s,r){return s+r.total;},0);
        var mngT=tangkar.reduce(function(s,r){return s+r.menunggu;},0);
        var totL=lapor.reduce(function(s,r){return s+r.total;},0);
        var prsL=lapor.reduce(function(s,r){return s+r.proses;},0);
        var waitT=tangkar.filter(function(r){return r.menunggu>0;});
        var prosL=lapor.filter(function(r){return r.proses>0;});

        var h="";

        // Pemisah halaman visual
        function pageBreak(){ h+='<div class="wd-page-break"></div>'; }
        function br()   { h+='<div class="wd-br"></div>'; }
        function brSm() { h+='<div class="wd-br-sm"></div>'; }

        // ── KATA PENGANTAR ──
        h+='<p class="wd-h-center">KATA PENGANTAR</p>';
        br();
        h+='<p class="wd-para">Puji syukur kepada Allah SWT atas rahmat-Nya, buku Laporan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Kabupaten Karawang '+nr+' dapat diselesaikan. Buku laporan ini dibuat sebagai bahan monitoring, evaluasi, maupun perencanaan pembangunan serta pelayanan publik di Lingkungan Pemerintah Kabupaten Karawang.</p>';
        brSm();
        h+='<p class="wd-para">Sesuai dengan amanat UU 25 tahun 2009 tentang Pelayanan Publik, bahwa pengelolaan pengaduan masyarakat memiliki arti yang sangat penting bagi peningkatan kualitas pelayanan publik. Pengawasan yang dilakukan oleh masyarakat terhadap penyelenggaraan pembangunan merupakan kontrol sosial yang sangat penting untuk mewujudkan pemerintah yang bersih dan bebas dari korupsi, kolusi, dan nepotisme. Oleh karena itu pengaduan masyarakat perlu ditangani secara cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>';
        brSm();
        h+='<p class="wd-para">Buku Laporan Pengaduan Pelayanan Publik ini dapat memberikan informasi bagi penyelenggara Pemerintahan untuk menciptakan transparansi dan akuntabilitas pelaksanaan pemerintahan sehingga dapat membangun kepercayaan masyarakat atas pelayanan publik yang diberikan. Hal ini sejalan dengan Peraturan Daerah Kabupaten Karawang Nomor 15 Tahun 2016 tentang Penyelenggaraan Pelayanan Publik serta Peraturan Bupati Karawang Nomor 88 Tahun '+th+' tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah.</p>';
        brSm();
        h+='<p class="wd-para">Buku laporan pengaduan ini memuat laporan pengaduan dari Aplikasi Tanggap Karawang (TANGKAR) dan Sistem Pengelolaan Pengaduan Pelayanan Publik Nasional Layanan Aspirasi dan Pengaduan Online Rakyat (SP4N LAPOR!) dari Android, website, lapor.go.id, facebook, instagram, twitter, whatsapp, sms gateway, email, dalam '+nr+'.</p>';
        brSm();
        h+='<p class="wd-para">Atas nama pimpinan, diucapkan terima kasih dan penghargaan setinggi-tingginya kepada Tim Pengelolaan Pengaduan Pelayanan Publik Pemerintah Kabupaten Karawang, khususnya kepada Pejabat Penghubung dan Admin Unit Penyelenggara Pelayanan (UPP) pada Perangkat Daerah Kabupaten Karawang serta Instansi Vertikal / BUMN / BUMD di Kabupaten Karawang; dan semua pihak yang terlibat langsung maupun secara tidak langsung dalam pengelolaan pengaduan.</p>';
        br();
        // TTD
        h+='<table class="wd-ttd-table"><tr><td style="width:50%;"></td><td style="width:50%;text-align:center;">';
        h+='<p class="wd-left" style="text-align:center;">Karawang,&nbsp;&nbsp;'+th+'</p>';
        h+='<p class="wd-left" style="text-align:center;">KEPALA DINAS KOMUNIKASI DAN INFORMATIKA KABUPATEN KARAWANG</p>';
        h+='<div style="height:50pt;"></div>';
        h+='<p class="wd-left" style="text-align:center;font-weight:bold;">'+namaTtd+'</p>';
        h+='<p class="wd-left" style="text-align:center;">'+pangkat+'</p>';
        h+='<p class="wd-left" style="text-align:center;">NIP. '+nip+'</p>';
        h+='</td></tr></table>';

        pageBreak();

        // ── BAB I ──
        h+='<p class="wd-bab">BAB I</p><p class="wd-bab">PENDAHULUAN</p>';
        br();
        h+='<p class="wd-para">Setiap warga negara berhak untuk mendapatkan pelayanan publik yang berkualitas, hal ini sesuai dengan amanat Undang - Undang Nomor 25 Tahun 2009 tentang Pelayanan Publik. Dimana tingkat kepuasan masyarakat terhadap pelayanan publik, menjadi salah satu tolak ukur capaian keberhasilan kinerja pemerintah. Salah satu upaya dalam meningkatkan kualitas pelayanan publik adalah memperkuat partisipasi masyarakat melalui pengelolaan pengaduan pelayanan publik yang cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>';
        brSm();
        h+='<p class="wd-para">Hal tersebut telah diatur dalam Peraturan Presiden Nomor 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik, dan di tingkat daerah melalui Peraturan Bupati Karawang Nomor 88 Tahun '+th+' tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah. Peraturan ini telah memberikan kepastian dan jaminan hukum bagi setiap masyarakat untuk dapat berpartisipasi aktif dalam penyelenggaraan pelayanan publik.</p>';
        brSm();
        h+='<p class="wd-para">Sebagai bentuk keseriusan Pemerintah Kabupaten Karawang dalam mengelola pengaduan pelayanan publik, yaitu dengan menyediakan Layanan Pengaduan Tanggap Karawang (Tangkar) dan SP4N Lapor. Tangkar dan SP4N Lapor dibentuk untuk merealisasikan kebijakan "No Wrong Door Policy", yang menjamin hak masyarakat agar pengaduan dari manapun dan jenis apapun, akan disalurkan kepada penyelenggara pelayanan publik yang berwenang menanganinya.</p>';
        brSm();
        h+='<p class="wd-para">Bentuk keseriusan tersebut di tuangkan dalam Aplikasi Tangkar dan SP4N Lapor yang merupakan jembatan komunikasi antara masyarakat dengan Pemerintah Daerah, sehingga terjalin komunikasi dua arah, interaktif dan dialogis, yang cepat merespon bila ada keluhan dan permasalahan di tengah masyarakat. Dengan adanya Tangkar dan SP4N Lapor, diharapkan pengaduan masyarakat mengenai pelayanan publik di Kabupaten Karawang dapat ditangani dengan cepat, transparan, dan akuntabel.</p>';
        brSm();
        h+='<p class="wd-para">Laporan rekapitulasi pengaduan Tangkar dan SP4N Lapor '+nr+' sebagai berikut:</p>';

        h+='<p class="wd-noindent">Total pengaduan sejumlah <strong>'+totT.toLocaleString("id-ID")+' ('+terbilang(totT)+')</strong> pengaduan di Aplikasi Tangkar;</p>';
        h+='<p class="wd-noindent">Total pengaduan sejumlah <strong>'+totL.toLocaleString("id-ID")+' ('+terbilang(totL)+')</strong> pengaduan melalui SP4N Lapor!</p>';

        if(waitT.length>0){
            h+='<p class="wd-noindent">Total pengaduan yang menunggu tindak lanjut sejumlah <strong>'+mngT+' ('+terbilang(mngT)+')</strong> pengaduan di Aplikasi Tangkar, di mana terdapat pada:</p>';
            brSm();
            h+='<p class="wd-caption">Tabel 1. Tabel Pengaduan Masyarakat Yang Menunggu Tindak Lanjut di '+nr+'</p>';
            h+='<table class="wd-table"><thead><tr><th style="width:8%;">No</th><th>OPD</th><th style="width:18%;">Menunggu</th></tr></thead><tbody>';
            waitT.forEach(function(r,i){ h+="<tr><td class='center'>"+(i+1)+"</td><td>"+r.opd+"</td><td class='center'>"+r.menunggu+"</td></tr>"; });
            h+="<tr class='total-row'><td colspan='2' class='center'>TOTAL JUMLAH PENGADUAN</td><td class='center'>"+mngT+"</td></tr></tbody></table>";
            brSm();
        } else {
            h+='<p class="wd-noindent">Tidak ada pengaduan yang menunggu pada SP4N Lapor!</p>';
        }

        h+='<p class="wd-noindent">Tidak ada pengaduan yang masih dalam proses di Aplikasi Tangkar</p>';

        if(prosL.length>0){
            h+='<p class="wd-noindent">Total pengaduan yang masih dalam proses tindak lanjut sejumlah <strong>'+prsL+' ('+terbilang(prsL)+')</strong> pengaduan di SP4N Lapor!</p>';
            brSm();
            h+='<p class="wd-caption">Tabel 3. Tabel Pengaduan Masyarakat Yang Dalam Proses Tindak Lanjut di '+nr+'</p>';
            h+='<table class="wd-table"><thead><tr><th style="width:8%;">No</th><th>ODP</th><th style="width:18%;">Proses</th></tr></thead><tbody>';
            prosL.forEach(function(r,i){ h+="<tr><td class='center'>"+(i+1)+"</td><td>"+r.unit+"</td><td class='center'>"+r.proses+"</td></tr>"; });
            h+="<tr class='total-row'><td colspan='2' class='center'>TOTAL JUMLAH PENGADUAN</td><td class='center'>"+prsL+"</td></tr></tbody></table>";
        } else {
            h+='<p class="wd-noindent">Tidak ada pengaduan yang masih dalam proses di SP4N Lapor!</p>';
        }

        pageBreak();

        // ── BAB II ──
        h+='<p class="wd-bab">BAB II</p><p class="wd-bab">REKAPITULASI PENGADUAN PELAYANAN PUBLIK</p><p class="wd-bab">MELALUI APLIKASI TANGKAR</p><p class="wd-bab">'+pl+'</p>';
        br();
        h+='<p class="wd-para">Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui aplikasi Tangkar selama '+nr+' per unit organisasi, yaitu sebagai berikut:</p>';
        tangkar.slice(0,10).forEach(function(r){
            h+='<p class="wd-noindent"><strong>'+r.opd+'</strong> sebanyak '+r.total.toLocaleString("id-ID")+' pengaduan, dengan capaian penyelesaian sebanyak '+r.selesai.toLocaleString("id-ID")+' pengaduan atau '+r.persen+'%;</p>';
        });
        br();
        h+='<p class="wd-bab">REKAPITULASI PENGADUAN PELAYANAN PUBLIK</p><p class="wd-bab">MELALUI SP4N LAPOR!</p><p class="wd-bab">'+pl+'</p>';
        br();
        h+='<p class="wd-para">Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui SP4N Lapor! selama '+nr+' per unit organisasi, yaitu sebagai berikut:</p>';
        lapor.slice(0,10).forEach(function(r){
            h+='<p class="wd-noindent"><strong>'+r.unit+'</strong> sebanyak '+r.total.toLocaleString("id-ID")+' pengaduan, dengan capaian penyelesaian sebanyak '+r.selesai.toLocaleString("id-ID")+' pengaduan atau '+r.persen+'%;</p>';
        });
        brSm();
        h+='<p class="wd-para">Rincian lengkap rekapitulasi pengaduan pelayanan publik terbanyak melalui Tangkar dan SP4N Lapor selama '+nr+' dapat dilihat pada Lampiran;</p>';

        // ── BAB III ──
        if(tDetails.length>0||lDetails.length>0){
            pageBreak();
            h+='<p class="wd-bab">BAB III</p><p class="wd-bab">RINCIAN PENGADUAN PELAYANAN PUBLIK</p><p class="wd-bab">PER INSTANSI MELALUI APLIKASI TANGKAR DAN SP4N LAPOR!</p><p class="wd-bab">'+pl+'</p>';
            br();
            var n=1;
            tDetails.forEach(function(d){
                h+='<p class="wd-inst-title">'+n+'. '+d.instansi.toUpperCase()+'</p>';
                h+='<p class="wd-inst-sub">'+n+'.1 PENGADUAN MELALUI APLIKASI TANGKAR</p>';
                if(d.total>0&&d.rows.length>0){
                    var dom=d.rows[0];
                    h+='<p class="wd-para">Dari total <strong>'+d.total.toLocaleString("id-ID")+'</strong> pengaduan yang masuk ke '+d.instansi+' di '+nr+', didominasi tentang <strong>'+dom.kategori.toUpperCase()+'</strong> sebanyak '+dom.jumlah.toLocaleString("id-ID")+' pengaduan. Jenis/Katagori pengaduan yang ditujukan '+d.instansi+' sebagai berikut:</p>';
                    h+='<table class="wd-table"><thead><tr><th>KATEGORI</th><th style="width:22%;">JUMLAH</th></tr></thead><tbody>';
                    d.rows.forEach(function(r){ h+="<tr><td>"+r.kategori+"</td><td class='center'>"+r.jumlah+"</td></tr>"; });
                    h+="<tr class='total-row'><td><strong>TOTAL PENGADUAN</strong></td><td class='center'><strong>"+d.total+"</strong></td></tr></tbody></table>";
                    brSm();
                }
                n++;
            });
            lDetails.forEach(function(d){
                h+='<p class="wd-inst-title">'+n+'. '+d.instansi.toUpperCase()+'</p>';
                h+='<p class="wd-inst-sub">'+n+'.1 PENGADUAN MELALUI SP4N LAPOR!</p>';
                if(d.total>0&&d.rows.length>0){
                    var dom=d.rows[0];
                    h+='<p class="wd-para">Dari total <strong>'+d.total.toLocaleString("id-ID")+'</strong> pengaduan yang masuk ke '+d.instansi+' di '+nr+', didominasi tentang <strong>'+dom.kategori.toUpperCase()+'</strong> sebanyak '+dom.jumlah.toLocaleString("id-ID")+' pengaduan. Jenis/Katagori pengaduan yang ditujukan '+d.instansi+' sebagai berikut:</p>';
                    h+='<table class="wd-table"><thead><tr><th>KATEGORI</th><th style="width:22%;">JUMLAH</th></tr></thead><tbody>';
                    d.rows.forEach(function(r){ h+="<tr><td>"+r.kategori+"</td><td class='center'>"+r.jumlah+"</td></tr>"; });
                    h+="<tr class='total-row'><td><strong>TOTAL PENGADUAN</strong></td><td class='center'><strong>"+d.total+"</strong></td></tr></tbody></table>";
                    brSm();
                }
                n++;
            });
        }

        return h;
    }

    /* ─── Tombol Pratinjau ─── */
    btnPreview.addEventListener("click", function(){
        var periode = buildPeriode();
        if(!periode){ showErr("Pilih jenis laporan dan lengkapi periode."); return; }
        if(!inpNama.value.trim()){ showErr("Isi nama laporan."); return; }
        if(!fileTangkar.files[0]){ showErr("Upload file Rekapitulasi Tangkar."); return; }
        if(!fileLapor.files[0])  { showErr("Upload file Rekapitulasi LAPOR!."); return; }

        hideErr();
        loadingMsg.textContent = "Memproses file Excel\u2026";
        loadingOverlay.classList.remove("d-none");

        loadSheetJS(function(){
            Promise.all([readFile(fileTangkar.files[0]), readFile(fileLapor.files[0])])
            .then(function(mains){
                var tangkar, lapor;
                try { tangkar=parseTangkar(parseWb(mains[0])); lapor=parseLapor(parseWb(mains[1])); }
                catch(err){ loadingOverlay.classList.add("d-none"); showErr("Gagal baca file utama: "+err.message); return; }
                if(!tangkar.length){ loadingOverlay.classList.add("d-none"); showErr("Data Tangkar kosong."); return; }
                if(!lapor.length)  { loadingOverlay.classList.add("d-none"); showErr("Data LAPOR kosong."); return; }

                var allDetail = tangkarDetailFiles.concat(laporDetailFiles);
                return Promise.all(allDetail.map(readFile)).then(function(dABs){
                    var tDet = dABs.slice(0,tangkarDetailFiles.length).map(function(ab,i){ return parseDetail(parseWb(ab),tangkarDetailFiles[i].name); });
                    var lDet = dABs.slice(tangkarDetailFiles.length).map(function(ab,i){ return parseDetail(parseWb(ab),laporDetailFiles[i].name); });

                    state.tangkarData=tangkar; state.laporData=lapor;
                    state.tangkarDetailData=tDet; state.laporDetailData=lDet;
                    state.jenis=periode.jenis; state.periodeLabel=periode.periodeLabel;
                    state.narasi=periode.narasi; state.tahun=periode.tahun;
                    state.namaLaporan=inpNama.value.trim();
                    state.namaTtd=inpNamaTtd.value.trim();
                    state.nipTtd=inpNipTtd.value.trim();
                    state.pangkat=inpPangkat.value.trim();

                    var html = renderPreview(tangkar,lapor,tDet,lDet,{
                        periodeLabel:state.periodeLabel, narasi:state.narasi, tahun:state.tahun,
                        namaTtd:state.namaTtd, nipTtd:state.nipTtd, pangkat:state.pangkat
                    });
                    previewContent.innerHTML=html;
                    previewContent.classList.remove("d-none");
                    previewPlaceholder.classList.add("d-none");
                    previewStatus.textContent=state.periodeLabel+" \u2014 "+tangkar.length+" instansi Tangkar, "+lapor.length+" instansi LAPOR";
                    if(btnDlPdf) btnDlPdf.classList.remove("d-none");
                    loadingOverlay.classList.add("d-none");
                });
            })
            .catch(function(err){
                loadingOverlay.classList.add("d-none");
                showErr("Error: "+err.message);
            });
        });
    });

    /* ─── Tombol Download PDF ─── */
    if(btnDlPdf){
        btnDlPdf.addEventListener("click", function(){
            if(!state.tangkarData){ showErr("Lakukan pratinjau terlebih dahulu."); return; }
            loadingMsg.textContent = "Membuat PDF\u2026";
            loadingOverlay.classList.remove("d-none");

            fetch(window.__COMP_DOWNLOAD_PDF_URL__, {
                method:"POST",
                headers:{
                    "Content-Type":"application/json",
                    "X-CSRF-TOKEN":window.__COMP_CSRF__,
                    "X-Requested-With":"XMLHttpRequest"
                },
                body: JSON.stringify({
                    jenis:          state.jenis,
                    periodeLabel:   state.periodeLabel,
                    narasi:         state.narasi,
                    tahun:          state.tahun,
                    namaLaporan:    state.namaLaporan,
                    namaTtd:        state.namaTtd,
                    nipTtd:         state.nipTtd,
                    pangkat:        state.pangkat,
                    tangkar:        state.tangkarData,
                    lapor:          state.laporData,
                    tangkarDetails: state.tangkarDetailData,
                    laporDetails:   state.laporDetailData,
                })
            })
            .then(function(res){ if(!res.ok) throw new Error("Server error "+res.status); return res.blob(); })
            .then(function(blob){
                loadingOverlay.classList.add("d-none");
                var url=URL.createObjectURL(blob);
                var a=document.createElement("a");
                a.href=url;
                a.download="Laporan-Pengaduan-"+state.periodeLabel.replace(/[^a-zA-Z0-9\-]/g,"-")+".pdf";
                document.body.appendChild(a); a.click(); document.body.removeChild(a);
                URL.revokeObjectURL(url);
            })
            .catch(function(err){
                loadingOverlay.classList.add("d-none");
                Swal.fire({icon:"error",title:"Gagal Mengunduh",text:"Terjadi kesalahan: "+err.message,confirmButtonColor:"#dc2626"});
            });
        });
    }

})();
