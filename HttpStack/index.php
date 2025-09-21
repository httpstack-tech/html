<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>HttpStack Prototype</title>
  <style>
    body { font-family: Arial, sans-serif; display: flex; }
    #layerMenu { width: 200px; background: #f8f8f8; padding: 1rem; }
    #content { flex: 1; padding: 1rem; border-left: 1px solid #ddd; }
    .layer-item { cursor: pointer; padding: 0.5rem; margin: 0.2rem 0; border-radius: 5px; }
    .layer-item:hover { background: #e0e0e0; }
  </style>
</head>
<body>

  <!-- Div A: Trigger (menu of layers) -->
  <div id="layerMenu">
    <div class="layer-item" data-layer="2">HTML</div>
    <div class="layer-item" data-layer="3">CSS</div>
    <div class="layer-item" data-layer="4">JavaScript</div>
    <div class="layer-item" data-layer="5">Web Server</div>
  </div>

  <!-- Div B: Dynamic Content -->
  <div id="content">
    <h2>Click a layer to load its technologies...</h2>
  </div>

  <script>
    // Event delegation: click menu → load content via AJAX
    document.getElementById('layerMenu').addEventListener('click', async (e) => {
      if (!e.target.classList.contains('layer-item')) return;

      const layerId = e.target.dataset.layer;

      // ✅ Ajax request to API (mock for now)
      try {
        const res = await fetch(`/api/layers/${layerId}/technologies`);
        const data = await res.json();

        // Render into Div B
        const contentDiv = document.getElementById('content');
        contentDiv.innerHTML = `
          <h2>${data.layer_name}</h2>
          <ul>
            ${data.technologies.map(t => `<li>${t}</li>`).join('')}
          </ul>
        `;
      } catch (err) {
        console.error(err);
        document.getElementById('content').innerHTML = `<p style="color:red;">Error loading data</p>`;
      }
    });
  </script>
</body>
</html>
