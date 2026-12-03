/**
 * SCORM 1.2 & SCORM 2004 Client Runtime Bridge
 * Implements window.API (1.2) and window.API_1484_11 (2004)
 */

function initScormApi(context) {
    const dataModel = Object.assign({}, context.initialTracks || {});
    let isInitialized = false;
    let isTerminated = false;
    let dirtyValues = {};

    function updateUi(element, value) {
        if (element.includes('lesson_status') || element.includes('completion_status')) {
            const el = document.getElementById('disp-status');
            if (el) el.innerText = value;
        }
        if (element.includes('score.raw')) {
            const el = document.getElementById('disp-score');
            if (el) el.innerText = value;
        }
        if (element.includes('suspend_data')) {
            const el = document.getElementById('disp-suspend');
            if (el) el.innerText = value;
        }
    }

    // SCORM 1.2 API
    window.API = {
        LMSInitialize: function(param) {
            isInitialized = true;
            isTerminated = false;
            logConsole("API.LMSInitialize('') -> 0");
            return "true";
        },
        LMSFinish: function(param) {
            if (!isInitialized) return "false";
            this.LMSCommit("");
            isInitialized = false;
            isTerminated = true;
            logConsole("API.LMSFinish('') -> 0");
            return "true";
        },
        LMSGetValue: function(element) {
            if (!isInitialized) return "";
            const val = dataModel[element] || "";
            logConsole(`API.LMSGetValue('${element}') -> '${val}'`);
            return String(val);
        },
        LMSSetValue: function(element, value) {
            if (!isInitialized) return "false";
            dataModel[element] = String(value);
            dirtyValues[element] = String(value);
            updateUi(element, value);
            logConsole(`API.LMSSetValue('${element}', '${value}') -> true`);
            return "true";
        },
        LMSCommit: function(param) {
            if (!isInitialized) return "false";
            logConsole(`API.LMSCommit('') -> committing ${Object.keys(dirtyValues).length} elements`);
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || window.CSRF_TOKEN || '';
            fetch('/api/scorm/commit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    cm_id: context.cmId,
                    data: dirtyValues,
                    _csrf: csrfToken
                })
            })
            .then(res => res.json())
            .then(data => {
                logConsole(`API.LMSCommit committed successfully! (Updated completion in LMS)`);
                dirtyValues = {};
            })
            .catch(err => {
                logConsole(`API.LMSCommit error: ${err.message}`);
            });

            return "true";
        },
        LMSGetLastError: function() { return "0"; },
        LMSGetErrorString: function(err) { return "No error"; },
        LMSGetDiagnostic: function(err) { return "No error"; }
    };

    // SCORM 2004 API (API_1484_11)
    window.API_1484_11 = {
        Initialize: function(param) {
            return window.API.LMSInitialize(param);
        },
        Terminate: function(param) {
            return window.API.LMSFinish(param);
        },
        GetValue: function(element) {
            return window.API.LMSGetValue(element);
        },
        SetValue: function(element, value) {
            return window.API.LMSSetValue(element, value);
        },
        Commit: function(param) {
            return window.API.LMSCommit(param);
        },
        GetLastError: function() { return "0"; },
        GetErrorString: function(err) { return "No error"; },
        GetDiagnostic: function(err) { return "No error"; }
    };

    // Auto-initialize
    if (context.version === '2004') {
        window.API_1484_11.Initialize('');
    } else {
        window.API.LMSInitialize('');
    }
}
