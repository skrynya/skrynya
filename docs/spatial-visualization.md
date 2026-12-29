# Spatial visualization

The scene renderer is not coupled to the equipment model. A source adapter supplies
`SpatialScene` (boxes and surfaces in millimeters, object identities, photos and
optional colors). `SpatialRenderer.vue` renders the same scene in front, plan and
rotatable orthographic 3D views. The 3D camera orbits by mouse/touch drag, arrow
keys or step controls, with bounded elevation and a stable scene frame. Camera
state stays separate from saved object poses. In a focused editable surface,
drag an object in 3D to move it in the shelf plane (X–Z) or constrain it to X,
Y, or Z. Drag the background or Shift-drag to orbit; height is bounded by
available shelf space for vertical dragging. World-coordinate deltas use the
fixed camera projection and frame at drag start; the whole-cabinet view never
edits placement by dragging. Positions remain drafts until explicitly saved. The projection and deterministic object packing
are pure functions under `components/spatial` and are independently tested.

Cabinets use `cabinetScene.ts` to turn section and shelf dimensions into that
contract. The cabinet structure adapter first distinguishes independent sections from
staggered tiers. When section envelopes overlap, matching measured shelf levels
with complementary widths can form rows across sections; each row receives its
own divider position. Otherwise sections advance independently (including
unequal shelf counts). The nominal dimensions of imported cabinets can include
wall thickness: use the measured cabinet envelope rather than adding walls and
boards twice. Missing axes are schematic; genuine overflow remains visible. The
entire scene uses one scale, and known shelf and object dimensions remain unchanged.
Closed cabinets and lockers include a rear wall inside the nominal enclosure;
open racks and shelving units omit that panel. Shelf-focused views stay independent.

The PHP adapter converts package Dimension/Thickness values to mm. Serial-specific
dimensions fall back to item dimensions per axis. Placement identities are the
actual pivot or container ID; repeats are not collapsed by item ID. Coordinates
use basis points (0–10000) across available surface travel and mm for elevation.
The stored layout epoch, generation and revision prevent stale updates and backup
restore replay. The existing layout_positions table is retained. No new tables
are needed for cabinet visualization.

Future floor, room and container adapters can produce the same scene with different
surface construction. Their placement sources and authorized persistence should
be integrated separately; do not add floor-specific layout branches to the renderer.

Cabinet-level wall color is stored in `extra.cabinet_overview.wall_color`, the
same nested field used by legacy archives. A layout editor can preview and
save or clear it without changing stock or shelf measurements. Explicit shelf
wall colors override the inherited cabinet color.


Containers reuse the same renderer and controls through the open-top enclosure
adapter. The container tab is available only when all three nominal dimensions
are positive. Its scene lists immediate item placements and nested containers;
a nested container links to its own visualization where available, so descendant
stock is never drawn twice.

Scene membership is explicit across every implemented storage surface. A
layout_positions row (even one with unset coordinates) means that its exact item
pivot or child container is included. Existing saved/legacy poses remain included;
unselected inventory is listed separately and never drawn or auto-packed.
Resetting coordinates retains membership; removing a scene object deletes its
pose only, not stock. Container item positions use the organization-scoped
item_container_id relation and cascade on physical placement removal. Older
native archives missing only this nullable column are verified against the
precise previous schema fingerprint; the legacy conversion format is unchanged.


Rooms use the same enclosure editor and membership/pose contract for direct
items, containers and equipment. They expose a custom related section only
when all dimensions are known. A simple polygon of 3–32 vertices can replace
the rectangular footprint. Vertices are normalized to basis points of the
measured width and depth, persisted in room Extra with optimistic revision
and restore-epoch checks. The renderer extrudes this footprint to measured
height; automatic placement uses the footprint to avoid concave cutouts,
and invalid or overflowing selected positions are indicated without scaling.
Room item and equipment layout positions use scoped nullable foreign keys;
native backups from before either additive layout-column extension are
validated using exact prior schema fingerprints.
