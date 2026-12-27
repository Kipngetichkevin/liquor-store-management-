/**
 * Receives sales and stock from the shop. It only writes rows and never sends any back.
 * It can open this one sheet only, not your other Google files.
 * @OnlyCurrentDoc
 */
const SECRET = '__SECRET__';

function doPost(e) {
  const lock = LockService.getScriptLock();
  try {
    const data = JSON.parse(e.postData.contents);
    if (data.secret !== SECRET) return answer({ ok: false, error: 'secret' });
    lock.waitLock(30000);
    const book = SpreadsheetApp.getActiveSpreadsheet();
    data.tabs.forEach(function (tab) { save(book, tab); });
    SpreadsheetApp.flush();
    return answer({ ok: true });
  } catch (problem) {
    return answer({ ok: false, error: String(problem.message || problem) });
  } finally {
    lock.releaseLock();
  }
}

function answer(value) {
  return ContentService.createTextOutput(JSON.stringify(value)).setMimeType(ContentService.MimeType.JSON);
}

function save(book, tab) {
  const width = tab.headers.length;
  let sheet = book.getSheetByName(tab.name);
  if (!sheet) sheet = book.insertSheet(tab.name, book.getNumSheets());
  if (sheet.getLastRow() === 0) {
    sheet.getRange(1, 1, 1, width).setValues([tab.headers])
      .setBackground('#5b21b6').setFontColor('#ffffff').setFontWeight('bold');
    sheet.setFrozenRows(1);
  }

  // The apostrophe keeps text as text: codes stay as typed and nothing can run as a formula.
  const rows = tab.rows.map(function (row) {
    return row.map(function (value) { return typeof value === 'string' && value !== '' ? "'" + value : value; });
  });

  const last = sheet.getLastRow();
  let extra = rows;
  if (tab.replace) {
    if (last > 1) sheet.getRange(2, 1, last - 1, width).clearContent();
  } else if (last > 1) {
    // Rows that are already here are updated, so sending twice never makes a double.
    const place = {};
    sheet.getRange(2, 1, last - 1, 1).getDisplayValues().forEach(function (cell, i) { place[cell[0]] = i + 2; });
    extra = [];
    const updates = [];
    rows.forEach(function (row, i) {
      const line = place[tab.rows[i][0]];
      if (line) updates.push({ line: line, row: row });
      else extra.push(row);
    });
    // Rows that follow each other are written together, which is much faster.
    updates.sort(function (a, b) { return a.line - b.line; });
    for (let i = 0; i < updates.length;) {
      let n = 1;
      while (i + n < updates.length && updates[i + n].line === updates[i].line + n) n++;
      sheet.getRange(updates[i].line, 1, n, width).setValues(updates.slice(i, i + n).map(function (u) { return u.row; }));
      i += n;
    }
  }

  if (extra.length === 0) return;
  const start = tab.replace ? 2 : last + 1;
  const missing = start + extra.length - 1 - sheet.getMaxRows();
  if (missing > 0) sheet.insertRowsAfter(sheet.getMaxRows(), missing);
  sheet.getRange(start, 1, extra.length, width).setValues(extra);
}
