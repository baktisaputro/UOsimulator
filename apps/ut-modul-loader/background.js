// Menampilkan progres pengambilan modul sebagai badge di ikon ekstensi.
chrome.runtime.onMessage.addListener((msg, sender) => {
  if (!msg || msg.type !== "UTX_BADGE" || !sender.tab) return;
  const tabId = sender.tab.id;
  chrome.action.setBadgeBackgroundColor({ tabId, color: msg.done ? "#1d7a4c" : "#163f94" });
  chrome.action.setBadgeText({ tabId, text: msg.text || "" });
});
