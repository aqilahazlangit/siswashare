<?php if (isset($errors["save"])): ?>
    <div class="alert alert-danger"><?php echo e($errors["save"]); ?></div>
<?php endif; ?>

<form method="post" id="item-form" data-original-expiry="<?php echo e($original_expiry ?? ""); ?>"
      onsubmit="return checkItemForm()" novalidate>

    <div class="form-group">
        <label for="name">Item name <span class="text-danger">*</span></label>
        <input type="text" class="form-control <?php echo isset($errors["name"]) ? "is-invalid" : ""; ?>"
               id="name" name="name" maxlength="100"
               value="<?php echo e($data["name"]); ?>"
               placeholder="e.g. Electric kettle, Study lamp">
        <small class="text-danger" id="name-error"><?php echo e($errors["name"] ?? ""); ?></small>
    </div>

    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="category_id">Category <span class="text-danger">*</span></label>
            <select class="form-control <?php echo isset($errors["category_id"]) ? "is-invalid" : ""; ?>"
                    id="category_id" name="category_id">
                <option value="">-- Select category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int)$cat["id"]; ?>"
                            data-name="<?php echo e($cat["name"]); ?>"
                            <?php if ((string)$data["category_id"] === (string)$cat["id"]) echo "selected"; ?>>
                        <?php echo e($cat["name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-danger" id="category_id-error"><?php echo e($errors["category_id"] ?? ""); ?></small>
        </div>

        <div class="form-group col-md-6">
            <label for="item_condition">Condition <span class="text-danger">*</span></label>
            <select class="form-control <?php echo isset($errors["item_condition"]) ? "is-invalid" : ""; ?>"
                    id="item_condition" name="item_condition">
                <option value="">-- Select condition --</option>
                <?php foreach (ITEM_CONDITIONS as $cond): ?>
                    <option value="<?php echo e($cond); ?>"
                            <?php if ($data["item_condition"] === $cond) echo "selected"; ?>>
                        <?php echo e(ucfirst($cond)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-danger" id="item_condition-error"><?php echo e($errors["item_condition"] ?? ""); ?></small>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="collection_point_id">Collection point <span class="text-danger">*</span></label>
            <select class="form-control <?php echo isset($errors["collection_point_id"]) ? "is-invalid" : ""; ?>"
                    id="collection_point_id" name="collection_point_id">
                <option value="">-- Select drop-off / pick-up point --</option>
                <?php foreach ($points as $pt): ?>
                    <option value="<?php echo (int)$pt["id"]; ?>"
                            data-lat="<?php echo e($pt["latitude"]); ?>"
                            data-lng="<?php echo e($pt["longitude"]); ?>"
                            data-address="<?php echo e($pt["address"]); ?>"
                            data-name="<?php echo e($pt["name"]); ?>"
                            <?php if ((string)$data["collection_point_id"] === (string)$pt["id"]) echo "selected"; ?>>
                        <?php echo e($pt["name"] . " (" . $pt["campus"] . ")" . ($pt["status"] === "closed" ? " [Closed]" : "")); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-danger" id="collection_point_id-error"><?php echo e($errors["collection_point_id"] ?? ""); ?></small>
        </div>

        <div class="form-group col-md-6">
            <label for="expiry_date">Expiry date <small class="text-muted">(required for Dry food)</small></label>
            <input type="date" class="form-control <?php echo isset($errors["expiry_date"]) ? "is-invalid" : ""; ?>"
                   id="expiry_date" name="expiry_date"
                   value="<?php echo e($data["expiry_date"]); ?>">
            <small class="text-danger" id="expiry_date-error"><?php echo e($errors["expiry_date"] ?? ""); ?></small>
        </div>
    </div>

    <div class="form-group">
        <label for="description">Description <span class="text-danger">*</span></label>
        <textarea class="form-control <?php echo isset($errors["description"]) ? "is-invalid" : ""; ?>"
                  id="description" name="description" rows="3" maxlength="1000"
                  placeholder="Describe defects, accessories, or preferred pick-up notes"><?php echo e($data["description"]); ?></textarea>
        <small class="text-danger" id="description-error"><?php echo e($errors["description"] ?? ""); ?></small>
    </div>

    <?php if ($is_admin): ?>
        <div class="form-group">
            <label for="status">Listing status (Admin)</label>
            <select class="form-control <?php echo isset($errors["status"]) ? "is-invalid" : ""; ?>"
                    id="status" name="status">
                <?php foreach (ITEM_STATUSES as $st): ?>
                    <option value="<?php echo e($st); ?>"
                            <?php if ($data["status"] === $st) echo "selected"; ?>>
                        <?php echo e(ucfirst($st)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-danger"><?php echo e($errors["status"] ?? ""); ?></small>
        </div>
    <?php elseif (!$is_edit): ?>
        <div class="alert alert-info small">
            New student listings start as <strong>Pending</strong> until reviewed by an admin.
        </div>
    <?php else: ?>
        <p class="small text-muted">
            Current status:
            <span class="badge <?php echo item_status_badge($data["status"]); ?>">
                <?php echo e(ucfirst($data["status"])); ?>
            </span>
        </p>
    <?php endif; ?>

    <!-- Live Collection Point Map Preview -->
    <div class="form-group">
        <label>Selected location preview</label>
        <div id="item-map" class="border rounded" style="height: 240px;"></div>
        <div id="map-address" class="small text-muted mt-1">Select a collection point to preview its map pin.</div>
        <div id="map-error" class="alert alert-warning small d-none mt-2 mb-0">
            Map tiles could not be loaded right now. You can still submit your listing using the address shown above.
        </div>
    </div>

    <div class="d-flex justify-content-between mt-4">
        <a href="<?php echo e($cancel_url); ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-success"><?php echo e($submit_label); ?></button>
    </div>
</form>