const fs = require('fs');
const path = require('path');
const { pathToFileURL } = require('url');

async function main() {
  const root = 'D:\\laragon\\www\\3DPrintHubDemo';
  const pluginCore = pathToFileURL(
    'C:\\Users\\TGDD-HP\\.understand-anything-plugin\\packages\\core\\dist\\index.js'
  ).href;
  const { validateGraph } = await import(pluginCore);

  const graphPath = path.join(root, '.ua', 'intermediate', 'assembled-graph.json');
  const lessonsPath = path.join(root, '.ua', 'intermediate', 'code-lessons.normalized.json');
  const reviewPath = path.join(root, '.ua', 'intermediate', 'review.json');

  const rawGraph = JSON.parse(fs.readFileSync(graphPath, 'utf8'));
  const rawLessons = JSON.parse(fs.readFileSync(lessonsPath, 'utf8'));

  const validation = validateGraph(rawGraph);
  const issues = [];

  if (!validation.success) {
    issues.push({ severity: 'fatal', message: validation.fatal || 'validateGraph failed' });
  }
  for (const iss of validation.issues || []) {
    issues.push({ severity: iss.level, category: iss.category, message: iss.message, path: iss.path });
  }

  // Layer coverage check
  const FILE_LEVEL_TYPES = new Set(['file', 'config', 'document', 'service', 'pipeline', 'table', 'schema', 'resource', 'endpoint']);
  const expectedLayerNodes = new Set(
    rawGraph.nodes.filter((n) => FILE_LEVEL_TYPES.has(n.type)).map((n) => n.id)
  );
  const seenInLayers = new Map();
  for (const layer of rawGraph.layers || []) {
    for (const nid of layer.nodeIds || []) {
      if (!expectedLayerNodes.has(nid)) {
        issues.push({ severity: 'error', category: 'layer-invalid-node', message: `Node ${nid} in ${layer.id} is missing or not file-level` });
      }
      if (seenInLayers.has(nid)) {
        issues.push({ severity: 'error', category: 'layer-duplicate', message: `Node ${nid} appears in multiple layers: ${seenInLayers.get(nid)} and ${layer.id}` });
      }
      seenInLayers.set(nid, layer.id);
    }
    if ((layer.nodeIds || []).length >= 8 && (!layer.containerLabels || layer.containerLabels.length === 0)) {
      issues.push({ severity: 'error', category: 'missing-container-labels', message: `Layer ${layer.id} has >= 8 nodes but no containerLabels` });
    }
  }
  for (const nid of expectedLayerNodes) {
    if (!seenInLayers.has(nid)) {
      issues.push({ severity: 'error', category: 'unassigned-node', message: `File-level node ${nid} is not assigned to any layer` });
    }
  }

  // Tour check
  const allNodeIds = new Set(rawGraph.nodes.map((n) => n.id));
  const tour = rawGraph.tour || [];
  if (tour.length < 5 || tour.length > 15) {
    issues.push({ severity: 'error', category: 'tour-count', message: `Expected 5..15 tour steps, got ${tour.length}` });
  }
  tour.forEach((step, idx) => {
    if (step.order !== idx + 1) {
      issues.push({ severity: 'error', category: 'tour-order', message: `Step ${idx} has order ${step.order}` });
    }
    if (!Array.isArray(step.nodeIds) || step.nodeIds.length === 0) {
      issues.push({ severity: 'error', category: 'tour-empty', message: `Step ${step.order} has empty nodeIds` });
    }
    for (const nid of step.nodeIds || []) {
      if (!allNodeIds.has(nid)) {
        issues.push({ severity: 'error', category: 'tour-dangling', message: `Tour step ${step.order} references missing node ${nid}` });
      }
    }
  });

  // Code lessons check
  if (rawLessons.version !== 1 || !rawLessons.generatedAt || typeof rawLessons.files !== 'object') {
    issues.push({ severity: 'error', category: 'lessons-schema', message: 'Invalid top-level code-lessons structure' });
  }
  const lessonFiles = rawLessons.files || {};
  for (const [fp, entry] of Object.entries(lessonFiles)) {
    if (fp.includes('\\') || path.isAbsolute(fp)) {
      issues.push({ severity: 'error', category: 'lessons-path', message: `Invalid path key: ${fp}` });
    }
    const fullPath = path.join(root, fp);
    if (!fs.existsSync(fullPath)) {
      issues.push({ severity: 'error', category: 'lessons-missing-file', message: `Missing file on disk: ${fp}` });
      continue;
    }
    if ((entry.sections || []).length > 10) {
      issues.push({ severity: 'error', category: 'lessons-max-sections', message: `${fp} has > 10 sections` });
    }
    if ((entry.sections || []).length > 0) {
      const lineCount = fs.readFileSync(fullPath, 'utf8').split(/\r?\n/).length;
      let prevEnd = 0;
      for (const sec of entry.sections) {
        const [s, e] = sec.lineRange || [0, 0];
        if (!(s >= 1 && s <= e && e <= lineCount && s > prevEnd)) {
          issues.push({ severity: 'error', category: 'lessons-line-range', message: `${fp} section "${sec.title}" bad lineRange [${s}, ${e}] (prevEnd=${prevEnd}, lines=${lineCount})` });
        }
        prevEnd = e;
      }
    }
  }

  const report = {
    valid: issues.length === 0,
    stats: {
      nodes: rawGraph.nodes.length,
      edges: rawGraph.edges.length,
      layers: rawGraph.layers.length,
      tourSteps: tour.length,
      codeLessonFiles: Object.keys(lessonFiles).length,
      detailedLessonFiles: Object.values(lessonFiles).filter((f) => (f.sections || []).length > 0).length,
    },
    issues,
  };
  fs.writeFileSync(reviewPath, JSON.stringify(report, null, 2), 'utf8');
  console.log(JSON.stringify(report, null, 2));
  process.exit(issues.length === 0 ? 0 : 1);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
