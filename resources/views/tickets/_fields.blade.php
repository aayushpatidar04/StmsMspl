{{-- Shared customer / product / complaint fields. Variables: $internal (bool), $branches, $sources, $salespersons,
optional $categories etc. --}}
<div class="card mb-3">
        <div class="card-header"><i class="bi bi-person-vcard"></i> Customer details</div>
        <div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label req">Customer / Company Name</label><input
                                name="customer_name" value="{{ old('customer_name') }}" class="form-control dup-check"
                                required maxlength="200"></div>
                <div class="col-md-6"><label class="form-label req">Contact Person</label><input name="contact_person"
                                value="{{ old('contact_person') }}" class="form-control" required maxlength="150"></div>
                <div class="col-md-6"><label class="form-label req">Contact Number</label><input name="contact_number"
                                value="{{ old('contact_number') }}" class="form-control dup-check" required
                                inputmode="tel" pattern="^\+?[\d\s\-]{10,16}$" placeholder="10-digit mobile"></div>
                <div class="col-md-6"><label class="form-label req">Email Address</label><input type="email"
                                name="contact_email" value="{{ old('contact_email') }}" class="form-control" required>
                </div>
                <div class="col-12"><label class="form-label req">Service Site Address</label><textarea
                                name="site_address" rows="2" class="form-control"
                                required>{{ old('site_address') }}</textarea></div>
                <div class="col-md-4"><label class="form-label">City</label><input name="city" value="{{ old('city') }}"
                                class="form-control"></div>
                <div class="col-md-4"><label class="form-label req">PIN Code</label><input name="pin_code"
                                value="{{ old('pin_code') }}" class="form-control" inputmode="numeric" pattern="\d{6}"
                                maxlength="6" required>
                </div>
                <div class="col-md-4"><label class="form-label req">@if($internal) Responsible Branch @else Nearest
                Service Location @endif</label>
                        <select name="branch_id" id="branch_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected(old('branch_id', $branches->count() === 1 ? $b->id : null) == $b->id)>{{ $b->name }}</option>@endforeach
                        </select>
                </div>
        </div>
</div>

<div class="card mb-3">
        <div class="card-header"><i class="bi bi-cpu"></i> Product details</div>
        <div class="card-body row g-3">
                <div class="col-md-3 col-6"><label class="form-label">Make</label><input name="product_make"
                                value="{{ old('product_make') }}" class="form-control"></div>
                <div class="col-md-3 col-6"><label class="form-label">Model</label><input name="product_model"
                                value="{{ old('product_model') }}" class="form-control"></div>
                <div class="col-md-3 col-6"><label class="form-label">Capacity</label><input name="product_capacity"
                                value="{{ old('product_capacity') }}" class="form-control" placeholder="e.g. 10 kVA">
                </div>
                <div class="col-md-3 col-6"><label class="form-label">Serial Number</label><input name="serial_number"
                                value="{{ old('serial_number') }}" class="form-control dup-check"></div>
        </div>
</div>

<div class="card mb-3">
        <div class="card-header"><i class="bi bi-chat-left-text"></i> Service request</div>
        <div class="card-body row g-3">
                <div class="col-12"><label class="form-label req">Problem Description</label><textarea
                                name="problem_description" rows="3" class="form-control" required
                                maxlength="5000">{{ old('problem_description') }}</textarea></div>
                @if($internal)
                        <div class="col-md-4"><label class="form-label">Request Source</label>
                                <select name="source_id" class="form-select">
                                        <option value="">Select…</option>
                                        @foreach($sources as $s)
                                                <option value="{{ $s->id }}" @selected(old('source_id') == $s->id)>{{ $s->name }}</option>
                                        @endforeach
                                </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Service Category</label>
                                <select name="category_id" id="category_id" class="form-select">
                                        <option value="">Select…</option>
                                        @foreach($categories as $c)
                                                <option value="{{ $c->id }}" data-code="{{ $c->code }}"
                                                        @selected(old('category_id') == $c->id)>
                                                        {{ $c->name }}
                                        </option>@endforeach
                                </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Service Coverage</label>
                                <select name="coverage_id" class="form-select">
                                        <option value="">Select…</option>
                                        @foreach($coverages as $c)
                                                <option value="{{ $c->id }}" @selected(old('coverage_id') == $c->id)>{{ $c->name }}
                                        </option>@endforeach
                                </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Priority</label>
                                <select name="priority_id" class="form-select">
                                        @foreach($priorities as $p)
                                                <option value="{{ $p->id }}" @selected(old('priority_id', $p->code === 'normal' ? $p->id : null) == $p->id)>{{ $p->name }}</option>
                                        @endforeach
                                </select>
                        </div>
                        {{-- Category-specific fields: shown only when relevant --}}
                        <div class="col-md-4 cat-field" data-cats="installation,commissioning,shifting_reinstallation"><label
                                        class="form-label">Invoice / PO reference</label><input
                                        name="extra_fields[po_reference]" value="{{ old('extra_fields.po_reference') }}"
                                        class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="warranty_service"><label class="form-label">Warranty valid
                                        till</label><input type="date" name="extra_fields[warranty_till]"
                                        value="{{ old('extra_fields.warranty_till') }}" class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="preventive_maintenance"><label class="form-label">AMC
                                        contract
                                        no.</label><input name="extra_fields[amc_contract]"
                                        value="{{ old('extra_fields.amc_contract') }}" class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="preventive_maintenance"><label class="form-label">Next PM due
                                        date</label><input type="date" name="pm_due_date" value="{{ old('pm_due_date') }}"
                                        class="form-control">
                        </div>
                        <div class="col-md-4 cat-field" data-cats="battery_replacement"><label class="form-label">Battery make /
                                        qty</label><input name="extra_fields[battery_details]"
                                        value="{{ old('extra_fields.battery_details') }}" class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="shifting_reinstallation"><label class="form-label">New site
                                        address</label><input name="extra_fields[new_site]"
                                        value="{{ old('extra_fields.new_site') }}" class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="site_visit_new_requirement"><label
                                        class="form-label">Requirement
                                        summary</label><input name="extra_fields[requirement]"
                                        value="{{ old('extra_fields.requirement') }}" class="form-control"></div>
                        <div class="col-md-4 cat-field" data-cats="load_test"><label class="form-label">Load test
                                        parameters</label><input name="extra_fields[load_test]"
                                        value="{{ old('extra_fields.load_test') }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Responsible Salesperson</label>
                                <select name="salesperson_id" class="form-select">
                                        <option value="">— None —</option>
                                        @foreach($salespersons as $s)
                                                <option value="{{ $s->id }}" @selected(old('salesperson_id') == $s->id)>{{ $s->name }}
                                        </option>@endforeach
                                </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Principal Reference No.</label><input
                                        name="principal_ref" value="{{ old('principal_ref') }}" class="form-control"></div>
                @endif
                <div class="col-md-4"><label class="form-label">Requester's Name</label><input name="requester_name"
                                value="{{ old('requester_name') }}" class="form-control"
                                placeholder="If registering on behalf of customer"></div>
                <div class="col-md-4"><label class="form-label">Requester's Email</label><input type="email"
                                name="requester_email" value="{{ old('requester_email') }}" class="form-control"></div>
                @if($internal)
                        <div class="col-md-4"><label class="form-label">Original request received at</label><input
                                        type="datetime-local" name="received_at" value="{{ old('received_at') }}"
                                        max="{{ now()->format('Y-m-d\TH:i') }}" class="form-control">
                                <div class="form-text">Leave blank if received just now. Escalation is measured from this time.
                                </div>
                        </div>
                        <div class="col-md-8"><label class="form-label">Additional email recipients</label><input
                                        name="extra_recipients" value="{{ old('extra_recipients') }}" class="form-control"
                                        placeholder="comma-separated emails for ticket updates"></div>
                @endif
                <div class="col-12"><label class="form-label">Supporting attachments</label><input type="file"
                                name="attachments[]" class="form-control" multiple
                                accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.txt,.eml,.msg">
                        <div class="form-text">Photos, error messages, emails or documents. Max 5 files,
                                {{ setting('max_upload_mb', 10) }} MB each.
                        </div>
                </div>
        </div>
</div>