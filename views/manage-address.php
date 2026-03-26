<div class="manage-address-container">
    <h1>Manage Address Pricing</h1>

    <div class="address-import-form">
        <form id="import-pricing-form" enctype="multipart/form-data">
            <label class="file-upload">
                <img src="http://www.electra.test/wp-content/uploads/electrascape-imports/importicon.svg" alt="Upload Icon" style="width:50px; margin-bottom:10px;">
                <div id="file-name">Browse Files<br></div>
                <input type="file" name="csv_file" accept=".csv" required>
            </label>
            <button type="submit">Upload & Import</button>


        </form>
    </div>

    <div id="progress-container" style="display:none;margin-top:20px;width:100%;background:#ddd;height:25px;border-radius:4px;">
        <div id="progress-bar" style="height:100%;width:0%;background:#4caf50;text-align:center;color:#fff;font-weight:bold;border-radius:4px;">
            0%
        </div>
    </div>
</div>

<div id="import-status" style="margin-top:20px;font-weight:bold;"></div>

<script>
    const fileInput = document.querySelector('input[name="csv_file"]');
    const fileNameDiv = document.getElementById('file-name');

    // Listen for file selection
    fileInput.addEventListener('change', function() {
        if (fileInput.files.length > 0) {
            fileNameDiv.innerText = fileInput.files[0].name; // Show file name
        } else {
            fileNameDiv.innerText = "Browse Files"; // Default text
        }
    });

    // Form submission
    document.getElementById('import-pricing-form').addEventListener('submit', function(e) {
        e.preventDefault();

        if (fileInput.files.length === 0) {
            alert("Please select a file first.");
            return;
        }

        const formData = new FormData();
        formData.append("csv_file", fileInput.files[0]);
        formData.append("action", "electra_upload_csv");
        formData.append("_wpnonce", "<?php echo wp_create_nonce('electra_import_nonce'); ?>");

        document.getElementById("import-status").innerText = "Uploading file...";
        document.getElementById("progress-container").style.display = "block";

        fetch(ajaxurl, {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    document.getElementById("import-status").innerText = "Error: " + data.data;
                    return;
                }
                document.getElementById("import-status").innerText = "File uploaded. Reading file...";
                processChunk(data.data.file, 0, data.data.total_rows);
            });
    });

    function processChunk(file, offset, totalRows) {
        let formData = new FormData();
        formData.append("action", "electra_import_chunk");
        formData.append("file", file);
        formData.append("offset", offset);
        formData.append("_wpnonce", "<?php echo wp_create_nonce('electra_import_nonce'); ?>");

        fetch(ajaxurl, {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {

                if (!data.success) {
                    document.getElementById("import-status").innerHTML = "Error: " + data.data;
                    return;
                }

                if (data.data.finished) {
                    updateProgress(100);
                    document.getElementById("import-status").innerHTML = "Import completed!";
                } else {
                    let next = data.data.next;

                    // Calculate % complete
                    let percent = ((next / totalRows) * 100).toFixed(1);
                    updateProgress(percent);

                    document.getElementById("import-status").innerHTML = "Imported " + next + " rows...";

                    processChunk(file, next, totalRows);
                }
            });
    }

    function updateProgress(percent) {
        const bar = document.getElementById("progress-bar");
        bar.style.width = percent + "%";
        bar.innerHTML = percent + "%";
    }
</script>