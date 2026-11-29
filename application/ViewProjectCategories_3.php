<?php
/*
 *  Project categories editor - compact PALETTE view (viewType=2)
 *      - LabVIEW-like palette: only node icons are visible grouped by category,
 *        click on icon opens small popup with node operations (rename, hide/show, delete, remove from category, edit links)
 *      - uses same backend endpoints as table/grid views:
 *          ?q=categoryOperation  (renameCategory, deleteCategory, addCategory, deleteNodeFromCategory)
 *          ?q=nodeOperation      (changeNodeDisplayName, changeNodeIsHidden, deleteNode)
 */
$h = function($s){ return htmlspecialchars((string)$s, ENT_QUOTES); };
$baseUrlParams = "q=projectCategoriesNodesEditor&projectId=" . $currentProjectId;
?>
<html>
<head>
    <meta charset="utf-8">
    <title>Project categories - palette</title>
    <style type="text/css">
        body{ font-family: Segoe UI, Arial, sans-serif; font-size: 12px; margin: 8px; background: #f4f4f4; }
        h1{ font-size: 16px; margin: 0 0 4px 0; }
        a{ color: #1a56a8; }
        #topBar{ display: flex; flex-wrap: wrap; gap: 4px 14px; align-items: center; margin-bottom: 6px; }
        #topBar input[type=text]{ font-size: 12px; padding: 1px 4px; }
        #paletteWrapper{ display: flex; flex-wrap: wrap; gap: 6px; align-items: flex-start; }

        .categoryBlock{ background: #fff; border: 1px solid #b9b9b9; border-radius: 3px; max-width: 100%; }
        .categoryHeader{ display: flex; align-items: center; gap: 4px; background: #dfe6ef; padding: 1px 4px; cursor: pointer; user-select: none; border-bottom: 1px solid #b9b9b9; }
        .categoryHeader .categoryName{ font-weight: bold; flex: 1; white-space: nowrap; }
        .categoryHeader .categoryCount{ color: #666; }
        .categoryHeader button{ font-size: 10px; padding: 0 3px; line-height: 14px; cursor: pointer; }
        .categoryBlock.collapsed .categoryNodes{ display: none; }
        .categoryBlock.collapsed .categoryHeader{ border-bottom: none; }
        .categoryNodes{ display: flex; flex-wrap: wrap; gap: 2px; padding: 3px; max-width: 520px; }
        .categoryNodes:empty::after{ content: "empty"; color: #999; font-style: italic; padding: 2px; }

        .nodeIcon{ width: 36px; height: 36px; border: 1px solid transparent; border-radius: 2px; display: flex; align-items: center; justify-content: center; cursor: pointer; overflow: hidden; background: #fff; }
        .nodeIcon:hover{ border-color: #3b7bd4; background: #eaf2fd; }
        .nodeIcon.selected{ border-color: #d48a00; background: #fff4dd; }
        .nodeIcon img{ max-width: 34px; max-height: 34px; }
        .nodeIcon .noImage{ font-size: 8px; line-height: 9px; text-align: center; color: #444; background: #d6d6d6; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; overflow: hidden; word-break: break-all; }
        .nodeIcon.hiddenNode{ opacity: 0.35; border-style: dashed; border-color: #999; }
        .nodeIcon.filteredOut{ display: none; }

        #nodePopup{ position: absolute; display: none; z-index: 100; background: #fff; border: 1px solid #555; border-radius: 3px; box-shadow: 2px 3px 8px rgba(0,0,0,0.3); padding: 6px; width: 250px; }
        #nodePopup .popupTitle{ font-weight: bold; font-size: 13px; word-break: break-all; }
        #nodePopup .popupSub{ color: #555; word-break: break-all; margin-bottom: 4px; }
        #nodePopup .popupImg{ text-align: center; margin: 4px 0; }
        #nodePopup .popupImg img{ max-width: 120px; max-height: 120px; }
        #nodePopup .row{ display: flex; gap: 3px; margin: 3px 0; }
        #nodePopup .row input[type=text]{ flex: 1; font-size: 12px; min-width: 0; }
        #nodePopup button{ font-size: 11px; cursor: pointer; }
        #nodePopup .links{ display: flex; gap: 8px; margin-top: 4px; }
        #nodePopup .closeBtn{ position: absolute; top: 2px; right: 4px; border: none; background: none; font-size: 14px; }
        #nodePopup .danger{ color: #a00; }
        #statusMsg{ color: #555; min-width: 200px; }
        #statusMsg.error{ color: #c00; }
    </style>

    <script type="text/javascript" src="javascript/utils.js"></script>
    <script type="text/javascript">
        addEventListener("load", () => {
            const projectId = document.querySelector('input[name="project_id"]').value;
            const popup = document.querySelector('#nodePopup');
            let currentIcon = null;

            function setStatus(msg, isError = false){
                const el = document.querySelector('#statusMsg');
                el.textContent = msg;
                el.classList.toggle('error', isError);
            }

            /* POST to ?q=categoryOperation (same as table/grid views) */
            function categoryOperation(params, callback){
                let xhr = new XMLHttpRequest();
                xhr.open("POST", `?q=categoryOperation&projectId=${projectId}`, true);
                xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhr.onreadystatechange = function(){
                    if (this.readyState == 4 && this.status == 200){
                        let response = {};
                        try { response = JSON.parse(this.responseText); } catch(e){ response = {status: 0, errorMsg: this.responseText}; }
                        callback(response);
                    }
                };
                params.projectId = projectId;
                xhr.send(Object.entries(params).map(([k, v]) => `${k}=${encodeURIComponent(v)}`).join('&'));
            }

            /* nodeOperation via shared utils.js serverAjaxPostSendReceive (same as grid view) */
            function nodeOperation(operation, postParams, callback){
                serverAjaxPostSendReceive(
                    ["q", "nodeOperation", "operation", operation],
                    ["projectId", projectId].concat(postParams),
                    callback
                );
            }

            /* all icon instances of same node (node can be in more categories) */
            const iconsOfNode = (nodeId) => [...document.querySelectorAll(`.nodeIcon[data-node-id="${nodeId}"]`)];

            function updateCategoryCounts(){
                document.querySelectorAll('.categoryBlock').forEach((block) => {
                    block.querySelector('.categoryCount').textContent = `(${block.querySelectorAll('.nodeIcon').length})`;
                });
            }

            /*
             *  POPUP
             */
            function openPopup(icon){
                if (currentIcon) currentIcon.classList.remove('selected');
                currentIcon = icon;
                icon.classList.add('selected');

                const d = icon.dataset;
                const isHidden = icon.classList.contains('hiddenNode');
                popup.querySelector('.popupTitle').textContent = d.displayName;
                popup.querySelector('.popupSub').textContent = `${d.className}  |  id: ${d.nodeId}  |  ${d.categoryName}`;
                const img = icon.querySelector('img');
                popup.querySelector('.popupImg').innerHTML = img ? `<img src="${img.getAttribute('src')}" alt="">` : '<i>no image</i>';
                popup.querySelector('input[name="newNodeName"]').value = d.displayName;
                popup.querySelector('button[data-op="toggleHidden"]').textContent = isHidden ? 'SET VISIBLE' : 'SET HIDDEN';
                popup.querySelector('button[data-op="removeFromCategory"]').style.display = d.categoryId ? '' : 'none';

                const q = `projectId=${projectId}&nodeId=${d.nodeId}&nodeClassName=${encodeURIComponent(d.className)}`;
                popup.querySelector('a[data-link="symbol"]').href = `?q=shapeDesigner&${q}`;
                popup.querySelector('a[data-link="schematic"]').href = `?q=ide&${q}`;
                popup.querySelector('a[data-link="code"]').href = `?q=codeEditor&${q}`;

                popup.style.display = 'block';
                const r = icon.getBoundingClientRect();
                let left = r.left + window.scrollX;
                const maxLeft = window.scrollX + document.documentElement.clientWidth - popup.offsetWidth - 4;
                popup.style.left = Math.max(4, Math.min(left, maxLeft)) + 'px';
                popup.style.top = (r.bottom + window.scrollY + 2) + 'px';
            }

            function closePopup(){
                popup.style.display = 'none';
                if (currentIcon) currentIcon.classList.remove('selected');
                currentIcon = null;
            }

            document.querySelector('#paletteWrapper').addEventListener('click', (event) => {
                const icon = event.target.closest('.nodeIcon');
                if (icon){
                    event.stopPropagation();
                    if (icon === currentIcon) closePopup(); else openPopup(icon);
                    return;
                }

                const btn = event.target.closest('.categoryHeader button');
                const block = event.target.closest('.categoryBlock');
                if (btn){
                    event.stopPropagation();
                    categoryButton(btn.dataset.op, block);
                    return;
                }
                if (event.target.closest('.categoryHeader')) block.classList.toggle('collapsed');
            });

            document.addEventListener('click', (event) => {
                if (!popup.contains(event.target) && !event.target.closest('.nodeIcon')) closePopup();
            });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closePopup(); });

            popup.querySelector('.closeBtn').onclick = closePopup;
            popup.querySelector('input[name="newNodeName"]').addEventListener('keydown', (event) => {
                if (event.key === 'Enter') popup.querySelector('button[data-op="rename"]').click();
            });

            popup.querySelectorAll('button[data-op]').forEach((btn) => {
                btn.onclick = () => nodeButton(btn.dataset.op);
            });

            /*
             *  NODE OPERATIONS
             */
            function nodeButton(op){
                if (!currentIcon) return;
                const icon = currentIcon;
                const nodeId = icon.dataset.nodeId;

                if (op === 'rename'){
                    const newName = popup.querySelector('input[name="newNodeName"]').value.trim();
                    if (newName === '' || newName === icon.dataset.displayName) return;
                    nodeOperation("changeNodeDisplayName", ["nodeId", nodeId, "nodeNewDisplayName", encodeURIComponent(newName)], (response) => {
                        if (response.status == 1){
                            iconsOfNode(nodeId).forEach((i) => { i.dataset.displayName = newName; i.title = `${newName}\n${i.dataset.className}`; });
                            popup.querySelector('.popupTitle').textContent = newName;
                            setStatus(`Node ${nodeId} renamed to "${newName}"`);
                        } else setStatus(`Rename failed: ${response.errorMsg}`, true);
                    });

                } else if (op === 'toggleHidden'){
                    const newHidden = icon.classList.contains('hiddenNode') ? 0 : 1;
                    nodeOperation("changeNodeIsHidden", ["nodeId", nodeId, "nodeNewIsHidden", newHidden], (response) => {
                        if (response.status == 1){
                            iconsOfNode(nodeId).forEach((i) => i.classList.toggle('hiddenNode', newHidden == 1));
                            popup.querySelector('button[data-op="toggleHidden"]').textContent = newHidden ? 'SET VISIBLE' : 'SET HIDDEN';
                            setStatus(`Node ${nodeId} set ${newHidden ? 'hidden' : 'visible'}`);
                        } else setStatus(`Hide/show failed: ${response.errorMsg}`, true);
                    });

                } else if (op === 'deleteNode'){
                    if (!confirm(`Delete node "${icon.dataset.displayName}" (${icon.dataset.className}) permanently?`)) return;
                    nodeOperation("deleteNode", ["nodeId", nodeId], (response) => {
                        if (response.status){
                            closePopup();
                            iconsOfNode(nodeId).forEach((i) => i.remove());
                            updateCategoryCounts();
                            setStatus(`Node ${nodeId} deleted`);
                        } else setStatus(`Delete failed: ${response.errorMsg}`, true);
                    });

                } else if (op === 'removeFromCategory'){
                    const categoryId = icon.dataset.categoryId;
                    categoryOperation({operation: "deleteNodeFromCategory", categoryId: categoryId, nodeId: nodeId}, (response) => {
                        if (response.status == 1){
                            closePopup();
                            if (iconsOfNode(nodeId).length == 1){
                                // last instance -> goes to "others"
                                const others = document.querySelector('.categoryBlock[data-category-id=""] .categoryNodes');
                                icon.dataset.categoryId = "";
                                icon.dataset.categoryName = "others";
                                if (others) others.appendChild(icon); else icon.remove();
                            } else icon.remove();
                            updateCategoryCounts();
                            setStatus(`Node ${nodeId} removed from category`);
                        } else setStatus(`Remove from category failed: ${response.errorMsg}`, true);
                    });
                }
            }

            /*
             *  CATEGORY OPERATIONS
             */
            function categoryButton(op, block){
                const categoryId = block.dataset.categoryId;
                const oldName = block.dataset.categoryName;

                if (op === 'renameCategory'){
                    const newName = prompt(`Rename category "${oldName}" to:`, oldName);
                    if (newName === null || newName.trim() === '' || newName === oldName) return;
                    categoryOperation({operation: "renameCategory", categoryId: categoryId, categoryName: newName.trim()}, (response) => {
                        if (response.status == 1){
                            block.dataset.categoryName = newName.trim();
                            block.querySelector('.categoryName').textContent = newName.trim();
                            block.querySelectorAll('.nodeIcon').forEach((i) => i.dataset.categoryName = newName.trim());
                            setStatus(`Category renamed to "${newName.trim()}"`);
                        } else setStatus(`Rename category failed: ${response.errorMsg}`, true);
                    });

                } else if (op === 'deleteCategory'){
                    if (!confirm(`Delete category "${oldName}"? Nodes stay in project (moved to others if not in another category).`)) return;
                    const icons = [...block.querySelectorAll('.nodeIcon')];
                    const others = document.querySelector('.categoryBlock[data-category-id=""] .categoryNodes');
                    let pending = icons.length;
                    const finish = () => {
                        categoryOperation({operation: "deleteCategory", categoryId: categoryId}, (response) => {
                            if (response.status == 1 || response.status === undefined){
                                block.remove();
                                updateCategoryCounts();
                                setStatus(`Category "${oldName}" deleted`);
                            } else setStatus(`Delete category failed: ${response.errorMsg}`, true);
                        });
                    };
                    if (pending == 0) { finish(); return; }
                    icons.forEach((icon) => {
                        categoryOperation({operation: "deleteNodeFromCategory", categoryId: categoryId, nodeId: icon.dataset.nodeId}, () => {
                            if (iconsOfNode(icon.dataset.nodeId).length == 1 && others){
                                icon.dataset.categoryId = ""; icon.dataset.categoryName = "others";
                                others.appendChild(icon);
                            } else icon.remove();
                            if (--pending == 0) finish();
                        });
                    });
                }
            }

            document.querySelector('#addCategoryButton').onclick = () => {
                const input = document.querySelector('input[name="newCategoryName"]');
                const name = input.value.trim();
                if (name === '') return;
                categoryOperation({operation: "addCategory", categoryName: name}, (response) => {
                    if (response.status == 1){
                        const html = `<div class="categoryBlock" data-category-id="${response.categoryId}" data-category-name="">
                            <div class="categoryHeader"><span class="categoryName"></span><span class="categoryCount">(0)</span>
                            <button data-op="renameCategory" title="Rename category">R</button><button data-op="deleteCategory" title="Delete category">X</button></div>
                            <div class="categoryNodes"></div></div>`;
                        document.querySelector('#paletteWrapper').insertAdjacentHTML('beforeend', html);
                        const block = document.querySelector('#paletteWrapper').lastElementChild;
                        block.dataset.categoryName = response.categoryName;
                        block.querySelector('.categoryName').textContent = response.categoryName;
                        input.value = '';
                        setStatus(`Category "${response.categoryName}" created`);
                    } else setStatus(`Create category failed: ${response.errorMsg}`, true);
                });
            };

            /*
             *  Filter + collapse/expand all
             */
            document.querySelector('#nodeFilter').addEventListener('input', (event) => {
                const f = event.target.value.toLowerCase();
                document.querySelectorAll('.nodeIcon').forEach((i) => {
                    const match = f === '' || i.dataset.displayName.toLowerCase().includes(f) || i.dataset.className.toLowerCase().includes(f);
                    i.classList.toggle('filteredOut', !match);
                });
                document.querySelectorAll('.categoryBlock').forEach((b) => {
                    const visible = b.querySelectorAll('.nodeIcon:not(.filteredOut)').length;
                    b.style.display = (f !== '' && visible == 0) ? 'none' : '';
                });
            });
            document.querySelector('#collapseAll').onclick = () => document.querySelectorAll('.categoryBlock').forEach((b) => b.classList.add('collapsed'));
            document.querySelector('#expandAll').onclick = () => document.querySelectorAll('.categoryBlock').forEach((b) => b.classList.remove('collapsed'));
        });
    </script>
</head>
<body>
<h1>Project categories editor - palette</h1>
<input name="project_id" type="hidden" value="<?= $h($currentProjectId) ?>"/>

<div id="topBar">
    <a href='?q=userProjectList'>Back to project list</a>
    <a href='?<?= $baseUrlParams ?>'>View as table</a>
    <a href='?<?= $baseUrlParams ?>&viewType=1'>View as grid</a>
    <a href="?q=ide&projectId=<?= $h($currentProjectId) ?>">NEW SCHEMATIC</a>
    <a href="?q=shapeDesigner&projectId=<?= $h($currentProjectId) ?>">NEW SYMBOL</a>
    <a href="?<?= $baseUrlParams ?>&viewType=2<?= $includeHiddenNodes ? '' : '&includeHiddenNodes=1'?>"><?= $includeHiddenNodes ? 'Show only visible nodes' : 'Show hidden nodes'?></a>
    <span>Filter: <input id="nodeFilter" type="text" placeholder="name or class" size="16"/></span>
    <span><button id="collapseAll">collapse all</button> <button id="expandAll">expand all</button></span>
    <span>New category: <input name="newCategoryName" type="text" size="14"/> <button id="addCategoryButton">ADD</button></span>
    <span id="statusMsg"></span>
</div>

<div id="paletteWrapper">
<?php
$renderCategory = function($categoryId, $categoryName, $nodes) use ($h){
    $isOthers = ($categoryId === "");
    ?>
    <div class="categoryBlock" data-category-id="<?= $h($categoryId) ?>" data-category-name="<?= $h($categoryName) ?>">
        <div class="categoryHeader" title="click to collapse/expand">
            <span class="categoryName"><?= $h($categoryName) ?></span>
            <span class="categoryCount">(<?= count($nodes) ?>)</span>
            <?php if (!$isOthers) { ?>
                <button data-op="renameCategory" title="Rename category">R</button><button data-op="deleteCategory" title="Delete category">X</button>
            <?php } ?>
        </div>
        <div class="categoryNodes"><?php foreach ($nodes as $node) { ?><div class="nodeIcon<?= $node['isHidden'] ? ' hiddenNode' : '' ?>"
                 data-node-id="<?= $h($node['id']) ?>"
                 data-class-name="<?= $h($node['className']) ?>"
                 data-display-name="<?= $h($node['displayName']) ?>"
                 data-category-id="<?= $h($isOthers ? '' : $node['categoryId']) ?>"
                 data-category-name="<?= $h($categoryName) ?>"
                 title="<?= $h($node['displayName'] . "\n" . $node['className']) ?>"><?php
                if ($node['image']) echo('<img src="' . $h($node['image']) . '" alt="" loading="lazy" />');
                else echo('<span class="noImage">' . $h($node['displayName']) . '</span>');
            ?></div><?php } ?></div>
    </div>
    <?php
};

foreach ($nodesNamesWithCategories as $categoryName => $categoryNodes){
    if ($categoryName == "0") $renderCategory("", "others", $categoryNodes);
    else $renderCategory((string)$categoryNodes[0]['categoryId'], $categoryName, $categoryNodes);
}
foreach ($emptyCategories as $category){
    $renderCategory((string)$category['id'], $category['name'], array());
}
?>
</div>

<div id="nodePopup">
    <button class="closeBtn" title="close">&times;</button>
    <div class="popupTitle"></div>
    <div class="popupSub"></div>
    <div class="popupImg"></div>
    <div class="row"><input name="newNodeName" type="text"/><button data-op="rename">RENAME</button></div>
    <div class="row">
        <button data-op="toggleHidden">SET HIDDEN</button>
        <button data-op="removeFromCategory" title="Remove node from this category only">REMOVE FROM CATEGORY</button>
    </div>
    <div class="row"><button data-op="deleteNode" class="danger">DELETE NODE</button></div>
    <div class="links">
        <a data-link="symbol" href="#">edit symbol</a>
        <a data-link="schematic" href="#">edit schematic</a>
        <a data-link="code" href="#">edit code</a>
    </div>
</div>
</body>
</html>
