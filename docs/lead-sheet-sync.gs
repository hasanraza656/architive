/**
 * Architive website leads -> Google Sheets CRM (tab "06_Lead_Tracker").
 *
 * SET-UP (one time, by the owner of the sheet):
 *  1. Open the Lead Tracker spreadsheet > Extensions > Apps Script. Paste this whole file, Save.
 *  2. Project Settings (gear icon) > Script properties > Add property:
 *       Name:  LEAD_SHEET_SECRET      Value: a long random text (e.g. 40+ letters and numbers). Keep a copy.
 *  3. Deploy > New deployment > type "Web app".
 *       Execute as: Me      Who has access: Anyone
 *     (the secret above protects it; without the secret every request is refused and nothing is changed)
 *  4. Copy the Web app URL. Give the developer the URL and the same secret. They go ONLY into the website's private .env file
 *     (LEAD_SHEET_URL and LEAD_SHEET_SECRET). Never put them in the sheet or in any page.
 *  5. After editing this script later: Deploy > Manage deployments > Edit > New version > Deploy (the URL stays the same).
 *
 * RULES THIS SCRIPT FOLLOWS
 *  - "Lead ID" is the unique key. A lead that is sent again (retry) updates its existing row, never adds a second one.
 *  - On an existing row it ONLY fills cells that are still EMPTY. Anything typed by the team (Lead Quality, Lead Status, Assigned To,
 *    follow-up dates, Quoted Amount, Won Revenue, Lost Reason, Notes, offline sync statuses, ...) is never changed.
 *  - Starting values (Lead Status = New, Lead Quality = Unreviewed, Record Type, offline sync = Not Ready) are written only when the row is created.
 *  - Columns are found by their header NAME (row 1), so you can move or add columns freely. A column whose name is not found is skipped
 *    and listed in the answer. Do not rename the headers the website uses (see WEBSITE_COLUMNS below).
 *  - Text that starts with = + - @ is stored as plain text, so nobody can plant a formula through the website form.
 */

var SHEET_NAME = '06_Lead_Tracker';
var KEY_COLUMN = 'Lead ID';
var UPDATED_COLUMN = 'Last Updated At';

/** Health check: opening the URL in a browser shows this (no data is returned). */
function doGet() {
  return json_({ ok: true, service: 'architive-lead-sync' });
}

function doPost(e) {
  var lock = LockService.getScriptLock();
  try {
    lock.waitLock(25000);
    var body = JSON.parse((e && e.postData && e.postData.contents) || '{}');
    var secret = PropertiesService.getScriptProperties().getProperty('LEAD_SHEET_SECRET');
    if (!secret || body.secret !== secret) { return json_({ ok: false, error: 'unauthorized' }); }

    var leadId = String(body.lead_id || '').trim();
    if (!leadId || !/^[A-Za-z0-9_-]{1,40}$/.test(leadId)) { return json_({ ok: false, error: 'bad lead id' }); }

    var sheet = SpreadsheetApp.getActive().getSheetByName(SHEET_NAME);
    if (!sheet) { return json_({ ok: false, error: 'tab not found: ' + SHEET_NAME }); }

    var lastCol = sheet.getLastColumn();
    var headers = sheet.getRange(1, 1, 1, lastCol).getValues()[0].map(function (h) { return String(h).trim(); });
    var col = {};                                   // header name -> 1-based column
    headers.forEach(function (h, i) { if (h && !col[h]) { col[h] = i + 1; } });
    if (!col[KEY_COLUMN]) { return json_({ ok: false, error: 'column not found: ' + KEY_COLUMN }); }

    var fields = body.fields || {};
    var defaults = body.defaults || {};
    var missing = [];

    // find the row of this lead
    var row = 0;
    var lastRow = sheet.getLastRow();
    if (lastRow >= 2) {
      var ids = sheet.getRange(2, col[KEY_COLUMN], lastRow - 1, 1).getValues();
      for (var i = 0; i < ids.length; i++) { if (String(ids[i][0]).trim() === leadId) { row = i + 2; break; } }
    }

    var now = new Date();
    if (row) {
      // existing row: fill EMPTY cells only
      Object.keys(fields).forEach(function (name) {
        if (!col[name]) { missing.push(name); return; }
        var cell = sheet.getRange(row, col[name]);
        if (cell.getValue() === '' || cell.getValue() === null) { cell.setValue(safe_(fields[name])); }
      });
      if (col[UPDATED_COLUMN]) { sheet.getRange(row, col[UPDATED_COLUMN]).setValue(now); }
      return json_({ ok: true, action: 'updated', row: row, missing: missing });
    }

    // new row
    var values = [];
    for (var c = 0; c < lastCol; c++) { values.push(''); }
    var put = function (name, v) {
      if (!col[name]) { if (missing.indexOf(name) === -1) { missing.push(name); } return; }
      values[col[name] - 1] = safe_(v);
    };
    Object.keys(fields).forEach(function (n) { put(n, fields[n]); });
    Object.keys(defaults).forEach(function (n) { put(n, defaults[n]); });
    if (col[UPDATED_COLUMN]) { values[col[UPDATED_COLUMN] - 1] = now; }
    put(KEY_COLUMN, leadId);

    var target = Math.max(sheet.getLastRow(), 1) + 1;
    sheet.getRange(target, 1, 1, lastCol).setValues([values]);
    return json_({ ok: true, action: 'inserted', row: target, missing: missing });
  } catch (err) {
    return json_({ ok: false, error: String(err && err.message ? err.message : err).slice(0, 200) });
  } finally {
    try { lock.releaseLock(); } catch (x) {}
  }
}

/** Text that looks like a formula is stored as plain text. */
function safe_(v) {
  if (typeof v !== 'string') { return v; }
  return /^[=+\-@]/.test(v) ? "'" + v : v;
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

/**
 * Optional manual test (Run > testInsert in the editor). Adds a row "ARC-TEST-0001" marked Test; run it twice to see that no second row appears.
 * Delete the test row afterwards.
 */
function testInsert() {
  var body = {
    secret: PropertiesService.getScriptProperties().getProperty('LEAD_SHEET_SECRET'),
    lead_id: 'ARC-TEST-0001',
    fields: { 'Lead ID': 'ARC-TEST-0001', 'Client Name': 'Test Person', 'Email': 'test@example.com', 'Service Requested': 'CAD Drafting', 'Inquiry Type': 'Free trial request' },
    defaults: { 'Lead Status': 'New', 'Lead Quality': 'Unreviewed', 'Record Type': 'Test', 'Google Offline Sync Status': 'Not Ready', 'Meta Offline Sync Status': 'Not Ready' }
  };
  Logger.log(doPost({ postData: { contents: JSON.stringify(body) } }).getContent());
}
