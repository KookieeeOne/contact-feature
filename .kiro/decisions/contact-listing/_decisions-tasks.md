# Decisions: Tasks — Contact Listing

> **Instructions:** Review each decision point below. Kiro recommendations are provided for guidance. Fill in your decisions in the "Answer" sections, then confirm when ready to proceed.

---

## Implementation Strategy

### Development Approach

**Question:** How should we organize the implementation work — build full vertical slices (backend + frontend per feature), or build all backend first then all frontend?

**Options:**
1. Layer-based (Kiro Recommended): Build the full PHP backend (database → repository → service → controller) first, then build the Angular frontend. This avoids context-switching between PHP and TypeScript, and lets the frontend consume real API endpoints from the start.
2. Vertical slices: Build each feature end-to-end (backend + frontend together) — e.g., listing first, then CRUD, then filters, then PDF export.
3. Frontend-first with mocks: Build the Angular UI with mock data first, then wire up the PHP backend.
4. Other (please specify): _______________________

**Answer:** 1

---

## Task Prioritization

### Build Order

**Question:** Which components should be built first within each layer?

**Options:**
1. Core CRUD first (Kiro Recommended): Database schema → Contact CRUD (create/read/update) → Listing with pagination → Filters & search → Soft delete → Address/Contact Person management → Display Name logic → PDF export. This establishes the data foundation early and builds outward.
2. Listing-first: Database schema → Listing with filters/search/pagination → CRUD operations → Sub-entity management → PDF export. Prioritizes the most visible screen first.
3. Domain model first: Database schema → All data models and validation → All business logic → All API endpoints → All frontend components. Groups by abstraction layer.
4. Other (please specify): _______________________

**Answer:** 1

---

## Testing Approach

### When to Write Property-Based Tests

**Question:** Should property-based tests be written alongside each feature (interleaved) or grouped into a dedicated testing phase?

**Options:**
1. Interleaved (Kiro Recommended): Write property-based tests as optional sub-tasks immediately after implementing each related feature. This catches issues early and keeps tests close to the code they validate.
2. Separate testing phase: Implement all features first, then write all 18 property-based tests in a dedicated phase at the end.
3. Critical properties only interleaved: Write tests for the most critical properties (P5, P7, P8, P11, P13) interleaved, defer the rest to a later phase.
4. Other (please specify): _______________________

**Answer:** 1

---

### Property-Based Test Grouping

**Question:** The design defines 18 correctness properties. How should they be distributed across tasks?

**Options:**
1. One property per sub-task (Kiro Recommended): Each property gets its own optional sub-task placed right after the feature it validates. This makes each test independently skippable and easy to track.
2. Grouped by domain: Group related properties into fewer sub-tasks (e.g., P1+P2+P3 as "filter properties", P5+P6 as "round-trip properties"). Fewer tasks but larger scope each.
3. Grouped by layer: One sub-task for all backend properties, one for all frontend properties.
4. Other (please specify): _______________________

**Answer:** 1

---

## Development Phases

### Milestone Breakdown

**Question:** How should we break the implementation into milestones/checkpoints?

**Options:**
1. Three milestones (Kiro Recommended): (1) Backend complete — database, all API endpoints, backend validation, and PDF export working. (2) Frontend core — listing screen, filters, CRUD forms, address/contact person management. (3) Frontend polish — DevExtreme advanced features, wiring everything together, final integration tests.
2. Two milestones: (1) Full CRUD working end-to-end (backend + frontend). (2) Everything else — filters, PDF, advanced grid features, sub-entity management.
3. Four milestones: (1) Database + backend CRUD. (2) Backend filters, delete, PDF. (3) Frontend listing + CRUD. (4) Frontend sub-entities, validation, polish.
4. Other (please specify): _______________________

**Answer:** 1

---

## Advanced DevExtreme Features

### Optional Grid Features

**Question:** The design includes several advanced DevExtreme grid features (column reordering, grouping, export-to-Excel, column chooser). Should these be core tasks or optional?

**Options:**
1. Column chooser required, rest optional (Kiro Recommended): Column chooser is explicitly in the requirements (Req 1.5). Column reordering, grouping, and export-to-Excel are design enhancements — include them as optional sub-tasks that can be skipped for faster MVP.
2. All required: Include all DevExtreme features as mandatory tasks since they're in the design.
3. All optional: Treat all advanced grid features as optional, focus only on basic grid display and pagination.
4. Other (please specify): _______________________

**Answer:** 2

---

## PDF Export Approach

### PDF Implementation Priority

**Question:** PDF export (Requirement 10) involves backend TCPDF generation with scope/content options. How should it be prioritized?

**Options:**
1. Implement last (Kiro Recommended): PDF export is a standalone feature with no dependencies from other features. Build it as one of the final tasks after all CRUD and listing functionality is complete.
2. Implement with backend: Build PDF export alongside other backend endpoints since it's all PHP/TCPDF.
3. Minimal PDF first, enhance later: Build a basic PDF export (all contacts, grid columns only) first, then add scope/content options as a separate task.
4. Other (please specify): _______________________

**Answer:** 1

---
