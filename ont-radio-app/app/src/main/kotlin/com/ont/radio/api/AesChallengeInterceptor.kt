package com.ont.radio.api

import okhttp3.Cookie
import okhttp3.CookieJar
import okhttp3.Interceptor
import okhttp3.Response
import javax.crypto.Cipher
import javax.crypto.spec.IvParameterSpec
import javax.crypto.spec.SecretKeySpec

/**
 * InfinityFree anti-bot "AES challenge" çözücü.
 * Sunucu şu sayfayı döner:
 *   a=toNumbers(hexKey); b=toNumbers(hexIv); c=toNumbers(hexCt);
 *   document.cookie="__test="+toHex(slowAES.decrypt(c,2,a,b))+...; location.href=url?i=1
 * slowAES.decrypt(c,2,a,b) == AES-128-CBC NoPadding. __test cookie'yi set edip yeniden dener.
 */
class AesChallengeInterceptor(private val cookieJar: CookieJar) : Interceptor {

    override fun intercept(chain: Interceptor.Chain): Response {
        val request = chain.request()
        val response = chain.proceed(request)

        val contentType = response.header("Content-Type") ?: ""
        if (!contentType.contains("text/html", ignoreCase = true) &&
            !contentType.contains("text/plain", ignoreCase = true) &&
            contentType.isNotEmpty()
        ) return response

        val body = try { response.peekBody(MAX_PEEK).string() } catch (e: Exception) { return response }
        val solved = solve(body) ?: return response

        response.close()
        val url = request.url
        val cookie = Cookie.Builder().name("__test").value(solved).domain(url.host).path("/").build()
        cookieJar.saveFromResponse(url, listOf(cookie))

        val retryUrl = url.newBuilder().addQueryParameter("i", "1").build()
        val retry = request.newBuilder().url(retryUrl).header("Cookie", mergeCookies(chain, url, "__test=$solved")).build()
        return chain.proceed(retry)
    }

    private fun mergeCookies(chain: Interceptor.Chain, url: okhttp3.HttpUrl, extra: String): String {
        val existing = cookieJar.loadForRequest(url).joinToString("; ") { "${it.name}=${it.value}" }
        return if (existing.isEmpty()) extra else "$existing; $extra"
    }

    /** challenge HTML'den __test çözümünü çıkar + hesapla. null = challenge değil. */
    fun solve(html: String): String? {
        if (!html.contains("/aes.js", ignoreCase = true) || !html.contains("slowAES.decrypt", ignoreCase = true)) return null
        val a = extractNumbers(html, "a") ?: return null
        val b = extractNumbers(html, "b") ?: return null
        val c = extractNumbers(html, "c") ?: return null
        return try {
            val key = SecretKeySpec(a, "AES")
            val iv = IvParameterSpec(b)
            val cipher = Cipher.getInstance("AES/CBC/NoPadding")
            cipher.init(Cipher.DECRYPT_MODE, key, iv)
            toHex(cipher.doFinal(c))
        } catch (e: Exception) {
            null
        }
    }

    private fun extractNumbers(html: String, name: String): ByteArray? {
        // var a=toNumbers("hex");  veya  a=toNumbers("hex")
        val regex = Regex("""(?:var\s+)?$name\s*=\s*toNumbers\("([a-fA-F0-9]+)"\)""")
        val hex = regex.find(html)?.groupValues?.get(1) ?: return null
        return hexToBytes(hex)
    }

    companion object {
        private const val MAX_PEEK = 64 * 1024L

        fun hexToBytes(hex: String): ByteArray {
            val len = hex.length / 2
            val out = ByteArray(len)
            for (i in 0 until len) {
                out[i] = ((Character.digit(hex[i * 2], 16) shl 4) + Character.digit(hex[i * 2 + 1], 16)).toByte()
            }
            return out
        }

        fun toHex(bytes: ByteArray): String {
            val sb = StringBuilder(bytes.size * 2)
            for (b in bytes) sb.append(String.format("%02x", b))
            return sb.toString()
        }
    }
}
