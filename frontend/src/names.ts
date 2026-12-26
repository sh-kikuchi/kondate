/** 読点やコンマで区切った文字を、名前の一覧にする。空と重複は除く。 */
export function splitNames(text: string): string[] {
  const names = text.split(/[、,，]/).map((name) => name.trim())
  return [...new Set(names)].filter((name) => name !== '')
}
