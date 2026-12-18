import axios, { type AxiosInstance, type AxiosRequestConfig, type InternalAxiosRequestConfig } from 'axios';
import JwtService from './JwtService';
import { getSocketId } from './EchoService';
import { getLocale } from './LocaleService';

export interface ApiEnvelope<T = any> {
  status: 'success' | 'error';
  message: string;
  data?: T;
  errors?: Record<string, string[]> | [];
}

interface RetryableConfig extends InternalAxiosRequestConfig {
  __retryCount?: number;
}

const MAX_RETRIES = 3;
const RETRY_DELAY_MS = 400; // doubles each attempt: 400ms, 800ms, 1600ms

const delay = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

// Only GET requests are retried: they're idempotent, so a transient network
// blip or a 5xx can be safely retried without risking a duplicate side
// effect (a retried POST could double-submit a quote, a message, etc.).
function shouldRetry(error: any, config?: RetryableConfig): boolean {
  if (!config || config.method?.toLowerCase() !== 'get') return false;
  const attempt = config.__retryCount ?? 0;
  if (attempt >= MAX_RETRIES) return false;
  const status = error?.response?.status;
  return !error.response || status >= 500;
}

/**
 * Thin static axios wrapper, ported from sos-maison-api-web-mobile's
 * ApiService: no payload encryption, no request de-duplication, single JWT
 * guard (artisan/particulier share one token, role lives on the user
 * object).
 */
class ApiService {
  public static instance: AxiosInstance;

  public static init(): void {
    ApiService.instance = axios.create({
      baseURL: import.meta.env.VITE_APP_API_URL ?? 'http://127.0.0.1:8787/api/v1',
      headers: { Accept: 'application/json' },
    });

    ApiService.instance.interceptors.request.use((config) => {
      const token = JwtService.getToken();
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
      const socketId = getSocketId();
      if (socketId) {
        config.headers['X-Socket-ID'] = socketId;
      }
      config.headers['Accept-Language'] = getLocale();
      return config;
    });

    ApiService.instance.interceptors.response.use(
      (response) => response,
      async (error) => {
        const config: RetryableConfig | undefined = error.config;
        if (shouldRetry(error, config)) {
          config!.__retryCount = (config!.__retryCount ?? 0) + 1;
          await delay(RETRY_DELAY_MS * 2 ** (config!.__retryCount - 1));
          return ApiService.instance.request(config!);
        }

        if (error?.response?.status === 401) {
          await JwtService.destroyToken();
        }
        return Promise.reject(error);
      }
    );
  }

  public static get<T = any>(url: string, params: AxiosRequestConfig['params'] = {}) {
    return ApiService.instance.get<ApiEnvelope<T>>(url, { params });
  }

  public static post<T = any>(url: string, payload: any = {}) {
    return ApiService.instance.post<ApiEnvelope<T>>(url, payload);
  }

  public static put<T = any>(url: string, payload: any = {}) {
    return ApiService.instance.put<ApiEnvelope<T>>(url, payload);
  }

  public static delete<T = any>(url: string) {
    return ApiService.instance.delete<ApiEnvelope<T>>(url);
  }
}

export default ApiService;
