# Formulation (AFOS-style) Module

Integrated into the main Laravel app (same pattern as Management Daily Report).

## URLs (after login)

- Master Data: `/formulation/master-data`
- Raw Materials: `/formulation/raw-materials`
- Formulas: `/formulation/formulas`
- Formulator: `/formulation/formulas/{id}/formulator`

## Permission

- Spatie permission: `formulation.access`
- Admins always have access
- Checkbox on user create/edit: **Formulation (AFOS) Access**

## Setup

```bash
php artisan migrate
php artisan optimize:clear
```

## MVP scope vs AFOS report

**Implemented:** Master data, raw materials, formulas (versioning via duplicate), formulator (Formulate / Calculate / Validate), cost output, print view.

**Deferred:** LIMS, full analytics, pricing scenarios, CSV import/export, audit log, label generator, advanced LP solver, multi-plant config.
