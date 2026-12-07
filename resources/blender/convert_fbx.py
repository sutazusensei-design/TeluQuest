"""
Konversi model monster FBX -> GLB (dimuat aplikasi Unity lewat glTFast) + potret PNG transparan untuk kartu Dex.

Dipanggil oleh Laravel (App\\Services\\ModelConverter):
    blender --background --factory-startup --python convert_fbx.py -- <input.fbx> <output.glb> <portrait.png> [size]

Hasil ringkasan dicetak sebagai satu baris JSON yang diawali "GEOAR_RESULT " agar mudah dibaca PHP.
"""
import json
import math
import os
import sys
import traceback

import bpy
from mathutils import Vector


def args_after_dashes():
    argv = sys.argv
    return argv[argv.index("--") + 1:] if "--" in argv else []


def reset_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def import_fbx(path):
    bpy.ops.import_scene.fbx(filepath=path, use_anim=True, automatic_bone_orientation=True)
    # Tekstur eksternal: FBX sering menyimpan path absolut milik komputer pembuatnya.
    # Cari ulang semua gambar yang hilang di folder sumber (termasuk subfolder, mis. Textures/).
    try:
        bpy.ops.file.find_missing_files(directory=os.path.dirname(os.path.abspath(path)))
    except Exception:
        pass
    meshes = [o for o in bpy.context.scene.objects if o.type == "MESH"]
    if not meshes:
        raise RuntimeError("File FBX tidak berisi mesh.")
    return meshes


def world_bounds(objects):
    lo = Vector((math.inf, math.inf, math.inf))
    hi = Vector((-math.inf, -math.inf, -math.inf))
    for obj in objects:
        for corner in obj.bound_box:
            p = obj.matrix_world @ Vector(corner)
            lo = Vector((min(lo.x, p.x), min(lo.y, p.y), min(lo.z, p.z)))
            hi = Vector((max(hi.x, p.x), max(hi.y, p.y), max(hi.z, p.z)))
    return lo, hi


def export_glb(path):
    bpy.ops.export_scene.gltf(
        filepath=path,
        export_format="GLB",
        export_apply=True,
        export_yup=True,
        export_animations=True,
        export_materials="EXPORT",
        export_image_format="AUTO",
    )


def set_engine(scene):
    """EEVEE bila tersedia (lebih bagus), jika tidak Workbench (selalu ada, tanpa GPU khusus)."""
    available = [e.identifier for e in bpy.types.RenderSettings.bl_rna.properties["engine"].enum_items]
    order = ["BLENDER_EEVEE", "BLENDER_EEVEE_NEXT", "BLENDER_WORKBENCH"]
    # Server tanpa GPU/layar (mis. Railway): GEOAR_RENDER_ENGINE=CYCLES (render CPU murni)
    forced = os.environ.get("GEOAR_RENDER_ENGINE", "").strip().upper()
    if forced:
        # Engine add-on (CYCLES) tidak ada di daftar enum statis: langsung coba pasang
        try:
            scene.render.engine = forced
            return forced
        except TypeError:
            print("GEOAR: engine " + forced + " tidak tersedia, memakai default")
    for engine in order:
        if engine in available:
            try:
                scene.render.engine = engine
                return engine
            except TypeError:
                continue
    return scene.render.engine


def render_portrait(meshes, path, size):
    scene = bpy.context.scene
    engine = set_engine(scene)
    scene.render.resolution_x = size
    scene.render.resolution_y = size
    scene.render.film_transparent = True
    scene.render.image_settings.file_format = "PNG"
    scene.render.image_settings.color_mode = "RGBA"

    if engine == "BLENDER_WORKBENCH":
        shading = scene.display.shading
        shading.light = "STUDIO"
        shading.color_type = "TEXTURE"
        shading.show_shadows = False
        shading.show_cavity = True
    elif engine == "CYCLES":
        # CPU murni: aman di server tanpa GPU/layar. Sampel kecil agar cepat & hemat RAM.
        scene.cycles.device = "CPU"
        scene.cycles.samples = int(os.environ.get("GEOAR_CYCLES_SAMPLES", "32"))
        scene.cycles.use_denoising = True
        scene.render.threads_mode = "FIXED"
        scene.render.threads = max(1, int(os.environ.get("GEOAR_RENDER_THREADS", "2")))
    else:
        try:
            scene.eevee.taa_render_samples = 32
        except AttributeError:
            pass

    # Cahaya lembut dari langit + matahari utama
    world = bpy.data.worlds.new("PortraitWorld")
    scene.world = world
    world.use_nodes = True
    bg = next(n for n in world.node_tree.nodes if n.type == "BACKGROUND")
    bg.inputs[0].default_value = (0.85, 0.88, 0.9, 1.0)
    bg.inputs[1].default_value = 0.9

    sun_data = bpy.data.lights.new("Key", type="SUN")
    sun_data.energy = 3.0
    sun = bpy.data.objects.new("Key", sun_data)
    sun.rotation_euler = (math.radians(50), math.radians(10), math.radians(35))
    scene.collection.objects.link(sun)

    lo, hi = world_bounds(meshes)
    center = (lo + hi) / 2
    radius = max((hi - lo).length / 2, 0.01)

    cam_data = bpy.data.cameras.new("PortraitCam")
    cam_data.lens_unit = "FOV"
    cam_data.angle = math.radians(26)
    cam = bpy.data.objects.new("PortraitCam", cam_data)
    scene.collection.objects.link(cam)
    scene.camera = cam

    # Depan-agak-samping (FBX Unity: depan model = -Y di Blender), sedikit dari atas
    direction = Vector((0.36, -1.0, 0.24)).normalized()
    distance = radius / math.sin(cam_data.angle / 2) * 0.78
    cam.location = center + direction * distance
    cam.rotation_euler = (center - cam.location).to_track_quat("-Z", "Y").to_euler()
    cam_data.clip_start = max(0.001, distance - radius * 3)
    cam_data.clip_end = distance + radius * 3

    scene.render.filepath = path
    bpy.ops.render.render(write_still=True)
    return engine


def main():
    args = args_after_dashes()
    if len(args) < 3:
        raise SystemExit("Pemakaian: -- <input.fbx> <output.glb> <portrait.png> [size]")
    src, glb, portrait = args[0], args[1], args[2]
    size = int(args[3]) if len(args) > 3 else 512

    result = {"ok": False}
    try:
        reset_scene()
        meshes = import_fbx(src)
        lo, hi = world_bounds(meshes)
        export_glb(glb)
        engine = render_portrait(meshes, portrait, size)
        images = [i for i in bpy.data.images if i.source == "FILE"]
        missing = [i.name for i in images if not os.path.exists(bpy.path.abspath(i.filepath))]
        result.update(
            ok=True,
            textures=len(images),
            missing_textures=missing,
            meshes=len(meshes),
            vertices=sum(len(m.data.vertices) for m in meshes),
            size_m=[round(v, 4) for v in (hi - lo)],
            engine=engine,
        )
    except Exception as exc:  # dilaporkan ke Laravel, bukan crash diam-diam
        result["error"] = str(exc)
        result["trace"] = traceback.format_exc()[-1500:]

    print("GEOAR_RESULT " + json.dumps(result), flush=True)
    sys.exit(0 if result["ok"] else 1)


main()
