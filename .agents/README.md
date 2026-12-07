# Agent Workspace — School Management System (SMS)

Folder នេះផ្ទុក Agent profiles ទាំង 4 និង `STATE.md` សម្រាប់គម្រោង **School Management System (`school_management_system`)**។

## Agents

| Agent | File | Role | Allowed Scope |
| :--- | :--- | :--- | :--- |
| **Architect** | [`architect.md`](./architect.md) | System analyst, researcher & technical architect | `docs/` only (`research/`, `dfd/`, `database/`, `api/`, `ui/`) |
| **Tasks** | [`tasks.md`](./tasks.md) | Feature & workflow builder | `backend/`, `web/`, `mobile/` (plus focused tests) |
| **Review** | [`review.md`](./review.md) | Code & QA reviewer | **Read-only** (no file edits) |
| **Bug** | [`bug.md`](./bug.md) | Root-cause debugger & surgical fixer | Targeted fixes + regression tests |

## Collaboration Workflow

1. **Architect** បង្កើតឯកសារមូលដ្ឋានក្នុង `docs/` (`research.md`, `dfd-0-1-2.md`, `erd-schema.md`, `api-spec.md`, `ui-components.md`)។
2. **Tasks** អាន Spec ពី `docs/` ហើយសរសេរកូដតាម Module នីមួយៗក្នុង `backend/`, `web/`, `mobile/`។
3. **Review** ពិនិត្យ Diff និងផ្ទៀងផ្ទាត់ថាកូដរបស់ **Tasks** ដើរតាម Spec ក្នុង `docs/` និងគ្មាន Regression។
4. **Bug** ចូលមកជួសជុលបញ្ហាជាក់លាក់ពេលតេស្តជួប Error ឬពេល **Review** រកឃើញបញ្ហា។

## Shared State

- ពិនិត្យ និង update [`STATE.md`](./STATE.md) រៀងរាល់ពេលចាប់ផ្តើម និងបញ្ចប់ session (IDE / CLI sync memory)។
- Workspace path បច្ចុប្បន្នត្រូវបានប្តូរពី `E:\school_management_system` (ក្នុង `node.md`) មក `C:\Users\nhastar\Desktop\Project School`។
