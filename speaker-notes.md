Speaker Notes — Student-Mentor System

**Marathi (मराठी) — संक्षेप स्पीकर नोट्स**

1) ओपनिंग (10–15s)
- नमस्कार सर, हे माझे Student‑Mentor System आहे. यात प्रोफाइल, मेसेजिंग आणि शोध फंक्शन आहेत.

2) लाईव्ह डेमो (60–90s)
- लॉगिन → [dashboard/student.php](dashboard/student.php) उघडा
- Branch सर्च बॉक्समध्ये "Computer" टाका → `Search` क्लिक करा
- फक्त त्या शाखेतील विद्यार्थी दिसतील.

3) तांत्रिक सारांश (30–45s)
- डेटाबेसमध्ये `branch` कॉलम आहे; मायग्रेशन: [db/migrate_add_branch.php](db/migrate_add_branch.php)
- DB कनेक्शन: [config/db.php](config/db.php) (uses `mysqli`)
- बॅकएंड क्वेरी: prepared statement वापरून `WHERE branch LIKE ?`

4) सिक्युरिटी (15–20s)
- Prepared statements आणि इनपुट ट्रिम/सॅनिटायझेशन वापरले आहेत — SQL injection टाळण्यासाठी.

5) फाईल्स दाखवा (15s)
- मुख्य फाइल्स: [dashboard/student.php](dashboard/student.php), [config/db.php](config/db.php), [db/migrate_add_branch.php](db/migrate_add_branch.php)

6) क्लोजिंग (10s)
- "मी हे स्लाइड किंवा PDF मध्ये पाठवू शकतो." किंवा "कोणतेही प्रश्न?"

Quick Q&A lines (मराठी)
- Q: "हे का काढलं?" — A: "शाखेनुसार त्वरित रिपोर्ट/फिल्टर करायला." 
- Q: "SQL injection ची खबरदारी कशी?" — A: "Prepared statements वापरल्या आहेत."

------------------------------------------------------

**English — Concise Speaker Notes**

1) Opening (10–15s)
- Hello Sir, this is my Student‑Mentor System. It handles profiles, messaging, and search.

2) Live demo (60–90s)
- Login → open [dashboard/student.php](dashboard/student.php)
- Type "Computer" into the Branch search box → click `Search`
- Shows only students from that branch.

3) Technical summary (30–45s)
- DB has `branch` column; migration: [db/migrate_add_branch.php](db/migrate_add_branch.php)
- DB connection: [config/db.php](config/db.php) (uses `mysqli`)
- Backend uses prepared statements: `WHERE branch LIKE ?`

4) Security (15–20s)
- Prepared statements and input sanitization to prevent SQL injection.

5) Files to show (15s)
- Key files: [dashboard/student.php](dashboard/student.php), [config/db.php](config/db.php), [db/migrate_add_branch.php](db/migrate_add_branch.php)

6) Closing (10s)
- "I can provide slides or a PDF with screenshots if you want." — "Any questions?"

Quick Q&A lines (English)
- Q: "Why this feature?" — A: "To quickly filter and report students by branch."
- Q: "How protected from SQL injection?" — A: "All DB queries use prepared statements."

------------------------------------------------------

Notes for professor/demo:
- Suggested order: Opening → Live demo → Technical summary → Security → Files → Q&A
- If you want, I can also: generate a one-page PDF slide, capture screenshots of the Students page, or format a printable one-page handout.
