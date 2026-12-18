<?php

namespace App\Services;

use App\Models\ServiceTicket;
use App\Models\TicketAssignment;
use App\Models\ServiceVisit;
use App\Models\PendingAction;
use App\Support\Settings;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

class GoogleSheetsService
{
    protected ?Sheets $sheets = null;
    protected ?string $spreadsheetId = null;
    protected array $ranges = [];

    public function __construct()
    {
        $this->loadRanges();
        // Only initialize client if configured
        if ($this->isConfigured()) {
            $this->initializeClient();
        }
    }

    protected function loadRanges(): void
    {
        $this->ranges = [
            'tickets' => Settings::get('google_sheets_tickets_range', 'Tickets'),
            'assignments' => Settings::get('google_sheets_assignments_range', 'Assignments'),
            'visits' => Settings::get('google_sheets_visits_range', 'Visits'),
            'pending_actions' => Settings::get('google_sheets_pending_actions_range', 'PendingActions'),
        ];
    }

    protected function initializeClient(): void
    {
        $json = Settings::get('google_sheets_service_account_json');
        $this->spreadsheetId = Settings::get('google_sheets_spreadsheet_id');

        if (! $json || ! $this->spreadsheetId) {
            throw new \RuntimeException('Google Sheets not configured. Set service account JSON and spreadsheet ID in settings.');
        }

        $credentials = is_array($json) ? $json : json_decode($json, true);
        if (! $credentials || ! is_array($credentials)) {
            throw new \RuntimeException('Invalid Google service account JSON.');
        }

        $client = new Client();
        $client->setAuthConfig($credentials);
        $client->addScope(Sheets::SPREADSHEETS);

        $this->sheets = new Sheets($client);
    }

    public function isConfigured(): bool
    {
        return Settings::bool('google_sheets_enabled')
            && Settings::get('google_sheets_spreadsheet_id')
            && Settings::get('google_sheets_service_account_json');
    }

    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Google Sheets not configured. Check settings.'];
        }

        try {
            $this->initializeClient();
            $spreadsheet = $this->sheets->spreadsheets->get($this->spreadsheetId);
            $title = $spreadsheet->properties->title ?? 'Unknown';

            return ['ok' => true, 'message' => "Connected to spreadsheet: {$title}"];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
        }
    }

    // ==================== TICKETS ====================

    public function upsertTicket(ServiceTicket $ticket): void
    {
        if (! $this->isConfigured()) return;

        $row = $this->mapTicketToRow($ticket);
        $range = $this->ranges['tickets'];
        $id = $ticket->id;

        $this->ensureSheet($range);
        $this->upsertRowById($range, $id, $row);
    }

    public function deleteTicket(int $ticketId): void
    {
        if (! $this->isConfigured()) return;

        $range = $this->ranges['tickets'];
        $this->deleteRowById($range, $ticketId);
    }

    protected function mapTicketToRow(ServiceTicket $t): array
    {
        $t->loadMissing(['branch', 'assignments.engineer', 'products']);

        $primaryAssignment = $t->assignments->first();
        $hasMultipleProducts = $t->products->count() > 1;

        return [
            $t->id,                              // 0: ID
            (string) $t->ticket_no,              // 1: Ticket No
            (string) ($t->branch?->name ?? ''), // 2: Branch
            (string) $t->customer_name,         // 3: Customer
            (string) $t->contact_person,        // 4: Contact Person
            (string) $t->contact_number,        // 5: Contact Number
            (string) $t->contact_email,         // 6: Contact Email
            (string) $t->site_address,          // 7: Site Address
            (string) $t->city,                  // 8: City
            (string) ($t->pin_code ?? ''),      // 9: Pin Code
            (string) ($hasMultipleProducts ? $t->productSummary() : ($t->product_make ?? '')), // 10: Product Make
            (string) ($hasMultipleProducts ? '' : ($t->product_model ?? '')), // 11: Product Model
            (string) ($hasMultipleProducts ? '' : ($t->product_capacity ?? '')), // 12: Product Capacity
            (string) $t->serialSummary(),       // 13: Serial Number(s)
            (string) $t->problem_description,   // 14: Problem Description
            (string) $t->status,                // 15: Status
            (string) ($primaryAssignment?->engineer?->name ?? ''), // 16: Assigned Engineer
            (string) ($t->received_at?->format('Y-m-d H:i') ?? ''), // 17: Received At
            (string) ($t->acknowledged_at?->format('Y-m-d H:i') ?? ''), // 18: Acknowledged At
            (string) ($t->closed_at?->format('Y-m-d H:i') ?? ''), // 19: Closed At
            (string) ($t->resolved_at?->format('Y-m-d H:i') ?? ''), // 20: Resolved At
            (string) ($t->created_at?->format('Y-m-d H:i') ?? ''), // 21: Created At
            (string) ($t->updated_at?->format('Y-m-d H:i') ?? ''), // 22: Updated At
        ];
    }

    // ==================== ASSIGNMENTS ====================

    public function upsertAssignment(TicketAssignment $assignment): void
    {
        if (! $this->isConfigured()) return;

        $row = $this->mapAssignmentToRow($assignment);
        $range = $this->ranges['assignments'];
        $id = $assignment->id;

        $this->ensureSheet($range);
        $this->upsertRowById($range, $id, $row);
    }

    public function deleteAssignment(int $assignmentId): void
    {
        if (! $this->isConfigured()) return;

        $range = $this->ranges['assignments'];
        $this->deleteRowById($range, $assignmentId);
    }

    protected function mapAssignmentToRow(TicketAssignment $a): array
    {
        $a->loadMissing(['ticket', 'engineer']);

        return [
            $a->id,                              // 0: ID
            (string) ($a->ticket?->ticket_no ?? ''), // 1: Ticket No
            (string) ($a->engineer?->name ?? ''),   // 2: Engineer
            (string) ($a->supportEngineer?->name ?? ''), // 3: Support Engineer
            (string) ($a->assigned_by?->name ?? ''), // 4: Assigned By
            (string) ($a->assigned_at?->format('Y-m-d H:i') ?? ''), // 5: Assigned At
            (string) ($a->planned_date ?? ''), // 6: Planned Date
            (string) ($a->planned_time ?? ''), // 7: Planned Time
            (string) ($a->expected_completion_at?->format('Y-m-d H:i') ?? ''), // 8: Expected Completion
            (string) ($a->instructions ?? ''), // 9: Instructions
            (string) ($a->tools_spares ?? ''), // 10: Tools/Spares
            (string) $a->kind,                  // 11: Kind
            (string) ($a->status ?? ''),       // 12: Status
            (string) ($a->accepted_at?->format('Y-m-d H:i') ?? ''), // 13: Accepted At
            (string) ($a->declined_at?->format('Y-m-d H:i') ?? ''), // 14: Declined At
            (string) ($a->change_reason ?? ''), // 15: Change Reason
        ];
    }

    // ==================== VISITS ====================

    public function upsertVisit(ServiceVisit $visit): void
    {
        if (! $this->isConfigured()) return;

        $row = $this->mapVisitToRow($visit);
        $range = $this->ranges['visits'];
        $id = $visit->id;

        $this->ensureSheet($range);
        $this->upsertRowById($range, $id, $row);
    }

    public function deleteVisit(int $visitId): void
    {
        if (! $this->isConfigured()) return;

        $range = $this->ranges['visits'];
        $this->deleteRowById($range, $visitId);
    }

    protected function mapVisitToRow(ServiceVisit $v): array
    {
        $v->loadMissing(['ticket', 'engineer']);

        return [
            $v->id,                              // 0: ID
            (string) ($v->ticket?->ticket_no ?? ''), // 1: Ticket No
            (string) ($v->engineer?->name ?? ''),   // 2: Engineer
            (string) ($v->visit_no ?? ''),      // 3: Visit No
            (string) ($v->travel_started_at?->format('Y-m-d H:i') ?? ''), // 4: Travel Started
            (string) ($v->started_at?->format('Y-m-d H:i') ?? ''), // 5: Started At
            (string) ($v->ended_at?->format('Y-m-d H:i') ?? ''), // 6: Ended At
            (string) ($v->submitted_at?->format('Y-m-d H:i') ?? ''), // 7: Submitted At
            (string) ($v->outcome ?? ''),      // 8: Outcome
            (string) ($v->remarks ?? ''),      // 9: Remarks
            (string) ($v->fsr_status ?? ''),   // 10: FSR Status
            (string) ($v->fsr_first_uploaded_at?->format('Y-m-d H:i') ?? ''), // 11: FSR Uploaded At
            (string) ($v->created_at?->format('Y-m-d H:i') ?? ''), // 12: Created At
            (string) ($v->updated_at?->format('Y-m-d H:i') ?? ''), // 13: Updated At
        ];
    }

    // ==================== PENDING ACTIONS ====================

    public function upsertPendingAction(PendingAction $pending): void
    {
        if (! $this->isConfigured()) return;

        $row = $this->mapPendingActionToRow($pending);
        $range = $this->ranges['pending_actions'];
        $id = $pending->id;

        $this->ensureSheet($range);
        $this->upsertRowById($range, $id, $row);
    }

    public function deletePendingAction(int $pendingId): void
    {
        if (! $this->isConfigured()) return;

        $range = $this->ranges['pending_actions'];
        $this->deleteRowById($range, $pendingId);
    }

    protected function mapPendingActionToRow(PendingAction $p): array
    {
        $p->loadMissing(['ticket', 'reason']);

        return [
            $p->id,                              // 0: ID
            (string) ($p->ticket?->ticket_no ?? ''), // 1: Ticket No
            (string) ($p->reason?->name ?? ''), // 2: Reason
            (string) $p->next_action,           // 3: Next Action
            (string) $p->responsible_person,    // 4: Responsible Person
            (string) ($p->responsible_email ?? ''), // 5: Responsible Email
            (string) ($p->responsible_whatsapp ?? ''), // 6: Responsible WhatsApp
            (string) ($p->expected_resolution_date ?? ''), // 7: Expected Resolution
            (string) ($p->next_customer_update_date ?? ''), // 8: Next Customer Update
            (string) ($p->remarks ?? ''),      // 9: Remarks
            $p->is_open ? 'Yes' : 'No',        // 10: Is Open
            (string) ($p->closed_at?->format('Y-m-d H:i') ?? ''), // 11: Closed At
            (string) ($p->created_at?->format('Y-m-d H:i') ?? ''), // 12: Created At
            (string) ($p->updated_at?->format('Y-m-d H:i') ?? ''), // 13: Updated At
        ];
    }

    // ==================== HELPER METHODS ====================

    /** Extract the bare sheet name from a range like "Tickets!A:Z" or "Tickets". */
    protected function sheetName(string $range): string
    {
        $pos = strpos($range, '!');
        return $pos !== false ? substr($range, 0, $pos) : $range;
    }

    /** Format a sheet name for use in an A1 range. */
    protected function formattedSheetName(string $range): string
    {
        $sheet = $this->sheetName($range);
        return "'" . str_replace("'", "''", $sheet) . "'";
    }

    /** Ensure a sheet exists in the spreadsheet, creating it if needed. */
    protected function ensureSheet(string $range): void
    {
        if (! $this->isConfigured()) return;

        $sheet = $this->sheetName($range);

        // Check whether the sheet already exists
        try {
            $spreadsheet = $this->sheets->spreadsheets->get($this->spreadsheetId);
            $exists = false;
            foreach ($spreadsheet->sheets as $s) {
                if ($s->properties->title === $sheet) {
                    $exists = true;
                    break;
                }
            }
            if ($exists) return;
        } catch (\Throwable $e) {
            // If we can't read the spreadsheet, try creating via batchUpdate anyway
        }

        // Create the sheet via batchUpdate
        $sheetProperties = new \Google\Service\Sheets\SheetProperties();
        $sheetProperties->setTitle($sheet);

        $addSheet = new \Google\Service\Sheets\AddSheetRequest();
        $addSheet->setProperties($sheetProperties);

        $request = new \Google\Service\Sheets\Request();
        $request->setAddSheet($addSheet);

        $batchUpdate = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest();
        $batchUpdate->setRequests([$request]);
        try {
            $this->sheets->spreadsheets->batchUpdate($this->spreadsheetId, $batchUpdate);
        } catch (\Throwable $e) {
            \Log::warning('Google Sheets: could not create sheet '.$sheet, [
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function upsertRowById(string $range, int|string $id, array $row): void
    {
        try {
            $rowNum = $this->findRowById($range, $id);

            if ($rowNum) {
                // Update existing row (cell range covering that row)
                $cellRange = $this->formattedSheetName($range) . "!A{$rowNum}:Z{$rowNum}";
                $this->sheets->spreadsheets_values->update(
                    $this->spreadsheetId,
                    $cellRange,
                    new ValueRange(['values' => [$row]]),
                    ['valueInputOption' => 'RAW']
                );
            } else {
                // Append new row (range = sheet name is valid for append)
                $this->sheets->spreadsheets_values->append(
                    $this->spreadsheetId,
                    $this->formattedSheetName($range),
                    new ValueRange(['values' => [$row]]),
                    ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']
                );
            }
        } catch (\Throwable $e) {
            \Log::error('Google Sheets upsert failed', [
                'range' => $range,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function deleteRowById(string $range, int|string $id): void
    {
        try {
            $rowNum = $this->findRowById($range, $id);

            if ($rowNum) {
                $cellRange = $this->formattedSheetName($range) . "!A{$rowNum}:Z{$rowNum}";
                $this->sheets->spreadsheets_values->clear(
                    $this->spreadsheetId,
                    $cellRange,
                    new \Google\Service\Sheets\ClearValuesRequest()
                );
            }
        } catch (\Throwable $e) {
            \Log::error('Google Sheets delete failed', [
                'range' => $range,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function findRowById(string $range, int|string $id): ?int
    {
        try {
            // Use the bare sheet name (e.g. "Tickets") so the API accepts the range
            $sheet = $this->formattedSheetName($range);
            $response = $this->sheets->spreadsheets_values->get($this->spreadsheetId, $sheet);
            $values = $response->getValues() ?? [];

            foreach ($values as $index => $row) {
                if (isset($row[0]) && (string)$row[0] === (string)$id) {
                    return $index + 1; // 1-indexed
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Google Sheets findRowById failed', [
                'range' => $range,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function fullSync(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Not configured'];
        }

        $counts = [
            'tickets' => 0,
            'assignments' => 0,
            'visits' => 0,
            'pending_actions' => 0,
        ];

        ServiceTicket::with(['branch', 'assignments.engineer'])->chunkById(100, function ($tickets) use (&$counts) {
            foreach ($tickets as $ticket) {
                $this->upsertTicket($ticket);
                $counts['tickets']++;
            }
        });

        TicketAssignment::with(['ticket', 'engineer'])->chunkById(100, function ($assignments) use (&$counts) {
            foreach ($assignments as $assignment) {
                $this->upsertAssignment($assignment);
                $counts['assignments']++;
            }
        });

        ServiceVisit::with(['ticket', 'engineer'])->chunkById(100, function ($visits) use (&$counts) {
            foreach ($visits as $visit) {
                $this->upsertVisit($visit);
                $counts['visits']++;
            }
        });

        PendingAction::with(['ticket'])->chunkById(100, function ($pendings) use (&$counts) {
            foreach ($pendings as $pending) {
                $this->upsertPendingAction($pending);
                $counts['pending_actions']++;
            }
        });

        return ['ok' => true, 'message' => 'Full sync completed', 'counts' => $counts];
    }
}