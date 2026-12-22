/* Creation Studio integration: render the existing local client NPC appearance data.
 * Original viewer copyright and MIT license retained. No game assets are included. */
import type { CharacterAppearance, CharacterItem } from "./CharacterBuilder.js";
import type { CreatureDisplayInfoExtra } from "./GameData.js";
import { EquipmentSlot, Gender } from "./constants.js";

// NPCItemDisplay indexes differ from character_inventory slots.
const npcSlots = [
	EquipmentSlot.Head,
	EquipmentSlot.Shoulders,
	EquipmentSlot.Shirt,
	EquipmentSlot.Chest,
	EquipmentSlot.Waist,
	EquipmentSlot.Legs,
	EquipmentSlot.Feet,
	EquipmentSlot.Wrists,
	EquipmentSlot.Hands,
	EquipmentSlot.Tabard,
	EquipmentSlot.Back,
] as const;

/** Accept only held equipment from the realm template, never override baked clothing. */
export function npcAppearance(row: CreatureDisplayInfoExtra, held: CharacterItem[] = []): CharacterAppearance {
	if (!row.race || (row.sex !== 0 && row.sex !== 1))
		throw new Error("Unsupported NPC race or sex in appearance table");
	const items: CharacterItem[] = row.itemDisplays
		.slice(0, npcSlots.length)
		.flatMap((displayId, index) => (displayId ? [{ slot: npcSlots[index], displayId }] : []));
	const allowed = new Set([EquipmentSlot.MainHand, EquipmentSlot.OffHand, EquipmentSlot.Ranged]);
	for (const item of held) if (allowed.has(item.slot)) items.push(item);
	return {
		race: row.race,
		gender: row.sex === 1 ? Gender.Female : Gender.Male,
		skin: row.skin,
		face: row.face,
		hairStyle: row.hairStyle,
		hairColor: row.hairColor,
		facialStyle: row.facialStyle,
		items,
		drawRanged:
			!held.some((item) => item.slot === EquipmentSlot.MainHand || item.slot === EquipmentSlot.OffHand) &&
			held.some((item) => item.slot === EquipmentSlot.Ranged),
	};
}

/** Normal client BakeName is a basename, sometimes given with its folder/extension. */
export function npcBakePath(name: string): string | undefined {
	const path = name.trim().replace(/\\/g, "/");
	const match = /^(?:Textures\/BakedNpcTextures\/)?([A-Za-z0-9_ .-]+?)(?:\.blp)?$/i.exec(path);
	if (!match || !match[1] || match[1] === "." || match[1] === "..") return undefined;
	return `Textures/BakedNpcTextures/${match[1]}.blp`;
}
