import { afterEach, describe, expect, it, vi } from "vitest";
import { Dbc } from "../formats/dbc.js";
import { M2TextureType } from "../formats/m2.js";
import { M2Instance } from "../render/M2Instance.js";
import { CreatureBuilder } from "./CreatureBuilder.js";
import { CharacterBuilder } from "./CharacterBuilder.js";
import { GameData, type CreatureDisplayInfoExtra } from "./GameData.js";
import { EquipmentSlot, Gender } from "./constants.js";
import { npcAppearance, npcBakePath } from "./npcAppearance.js";

const extra: CreatureDisplayInfoExtra = {
	id: 42, race: 1, sex: 0, skin: 3, face: 4, hairStyle: 5, hairColor: 6, facialStyle: 7,
	itemDisplays: [101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111],
	flags: 0, bakeName: "SyntheticNPC.blp",
};
const bake = { width: 1, height: 1, data: new Uint8Array([17, 45, 94, 255]) };
afterEach(() => vi.restoreAllMocks());

describe("NPC appearance data (synthetic fixtures, no game assets)", () => {
	it("reads all fields at the WotLK offsets, including equipment, flags and bake filename", async () => {
		const str = new TextEncoder().encode("\0SyntheticNPC.blp\0");
		const buffer = new ArrayBuffer(20 + 84 + str.length);
		new Uint8Array(buffer, 0, 4).set(new TextEncoder().encode("WDBC"));
		const view = new DataView(buffer);
		[1, 21, 84, str.length].forEach((v, i) => view.setUint32(4 + i*4, v, true));
		[42, 1, 0, 3, 4, 5, 6, 7, ...extra.itemDisplays, 0, 1].forEach((v,i) => view.setUint32(20+i*4,v,true));
		new Uint8Array(buffer, 104).set(str);
		const data = new GameData({ loadDbc: vi.fn(async () => new Dbc(buffer)) } as any);
		expect((await data.creatureDisplayInfoExtra()).get(42)).toEqual(extra);
		const invalid = new GameData({loadDbc: vi.fn(async () => ({fieldCount:20,recordSize:80}))} as any);
		await expect(invalid.creatureDisplayInfoExtra()).rejects.toThrow("21 fields");
	});
	it("normalizes existing bake paths and forbids path traversal", () => {
		expect(npcBakePath("SyntheticNPC")).toBe("Textures/BakedNpcTextures/SyntheticNPC.blp");
		expect(npcBakePath("Textures\\BakedNpcTextures\\SyntheticNPC.BLP")).toBe("Textures/BakedNpcTextures/SyntheticNPC.blp");
		for (const name of ["../File.blp", "Textures/Other/file.blp", "", "/absolute.blp", ".."]) expect(npcBakePath(name)).toBeUndefined();
	});
	it("maps armor and held equipment without replacing the NPC's original clothes", () => {
		const app = npcAppearance(extra, [{slot: EquipmentSlot.MainHand, displayId:900}, {slot: EquipmentSlot.Head,displayId:999}]);
		expect(app).toMatchObject({race:1, gender:Gender.Male, face:4, hairStyle:5, hairColor:6, facialStyle:7});
		expect(app.items?.map(i=>i.slot)).toEqual([0,2,3,4,5,6,7,8,9,18,14,15]);
		expect(app.items?.[0].displayId).toBe(101);
		expect(app.items?.at(-1)?.displayId).toBe(900);
	});
	it("routes humanoid records through CharacterBuilder using existing baked pixels, model path and held gear", async () => {
		const instance = { scale:{setScalar:vi.fn()}, previewNotice:"" } as any;
		const build = vi.spyOn(CharacterBuilder.prototype, "build").mockResolvedValue(instance);
		const assets = { loadBlp: vi.fn(async () => bake) } as any;
		const data = {
			creatureDisplayInfo: async()=>new Map([[1,{extendedDisplayInfoId:42,modelId:7,scale:1.2}]]),
			displayModelPath: async()=> "Character\\Synthetic\\Male\\Test.m2",
			creatureDisplayInfoExtra: async()=>new Map([[42,extra]]),
			creatureModelData: async()=>new Map([[7,{scale:1.5}]]),
		} as any;
		const held = [{slot: EquipmentSlot.MainHand,displayId:900}];
		await new CreatureBuilder(assets,data,{} as any).build(1,undefined,held);
		expect(assets.loadBlp).toHaveBeenCalledWith("Textures/BakedNpcTextures/SyntheticNPC.blp");
		expect(build).toHaveBeenCalledWith(expect.objectContaining({race:1,items:expect.arrayContaining(held)}),
			{modelPath:"Character\\Synthetic\\Male\\Test.m2",bakedSkin:bake});
		expect(instance.scale.setScalar.mock.calls[0][0]).toBeCloseTo(1.8);
		expect(instance.previewNotice).toBe("");
	});
	it("keeps ordinary creature handling independent of the extended appearance table", async () => {
		const instance = {scale:{setScalar:vi.fn()},hasTextureType:()=>true,setReplaceableTexture:vi.fn()} as any;
		vi.spyOn(M2Instance,"create").mockResolvedValue(instance);
		const assets={loadModel:vi.fn(async()=>({dir:"creature/test/"})),loadTexture:vi.fn(async()=>({}))} as any;
		const extraLookup=vi.fn();
		const data={creatureDisplayInfo:async()=>new Map([[1,{extendedDisplayInfoId:0,modelId:1,scale:1,textureVariation:["skin","",""]}]]),
			displayModelPath:async()=>"Creature/Test/Test.m2",creatureDisplayInfoExtra:extraLookup,creatureModelData:async()=>new Map()} as any;
		await new CreatureBuilder(assets,data,{} as any).build(1);
		expect(extraLookup).not.toHaveBeenCalled();
		expect(assets.loadTexture).toHaveBeenCalledWith("creature/test/skin.blp");
		expect(instance.setReplaceableTexture).toHaveBeenCalledWith(M2TextureType.Monster1,expect.anything());
	});
	it("passes original bake bytes to the actual CharacterBuilder skin texture without compositing", async () => {
		const body = {geosetIds:[0,1,501],setGeosetFilter:vi.fn(),ownTexture:vi.fn(),
			setReplaceableTexture:vi.fn(),hasTextureType:()=>false,dispose:vi.fn()} as any;
		vi.spyOn(M2Instance,"create").mockResolvedValue(body);
		const data = {races:async()=>new Map([[1,{flags:0,clientPrefix:"Hu"}]]),
			itemDisplayInfo:async()=>new Map(),items:async()=>new Map(),findHairGeoset:async()=>({geoset:1}),
			findFacialHairStyle:async()=>null,helmetGeosetVisData:async()=>new Map(),findCharSection:async()=>undefined} as any;
		const assets = {loadModel:vi.fn(async()=>({})), loadBlp:vi.fn()} as any;
		const result=await new CharacterBuilder(assets,data,{} as any).build({race:1,gender:Gender.Male},{modelPath:"test.m2",bakedSkin:bake});
		expect(result).toBe(body);
		const skin=body.setReplaceableTexture.mock.calls.find((x:any[])=>x[0]===M2TextureType.Skin)[1];
		expect(Array.from(skin.image.data)).toEqual([17,45,94,255]);
		expect(body.ownTexture).toHaveBeenCalledWith(skin);
		expect(assets.loadBlp).not.toHaveBeenCalled();
		expect(body.setGeosetFilter).toHaveBeenCalled();
	});
});
