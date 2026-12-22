@section('title', '设置')

<x-app-layout>
    <div class="my-6 md:my-9">
        <p class="mb-3 font-semibold text-lg text-gray-700">基础设置</p>
        <form id="settings-form" action="{{ route('settings.update') }}" method="POST">
            @csrf
            <div class="overflow-hidden sm:rounded-md shadow-custom">
                <div class="px-3 py-4 bg-white sm:p-6">
                    <div class="grid grid-cols-6 gap-6">
                        <div class="col-span-6 sm:col-span-3">
                            <label for="email" class="block text-sm font-medium text-gray-700">邮箱</label>
                            <x-input type="text" id="email" autocomplete="email" value="{{ Auth::user()->email }}" disabled readonly/>
                        </div>

                        <div class="col-span-6 sm:col-span-3">
                            <label for="name" class="block text-sm font-medium text-gray-700">昵称</label>
                            <x-input type="text" name="name" id="name" autocomplete="name" value="{{ Auth::user()->name }}"/>
                        </div>

                        <div class="col-span-6 sm:col-span-3">
                            <label for="default_strategy" class="block text-sm font-medium text-gray-700">默认上传策略</label>
                            <x-select id="default_strategy" name="configs[default_strategy]" autocomplete="default-strategy">
                                @if(Auth::user()->group)
                                    <option value="0">未选择</option>
                                    @foreach(Auth::user()->group->strategies as $strategy)
                                        <option value="{{ $strategy->id }}" @selected(Auth::user()->configs->get('default_strategy') == $strategy->id)>{{ $strategy->name }}</option>
                                    @endforeach
                                @else
                                    <option value="0">系统默认</option>
                                @endif
                            </x-select>
                        </div>

                        <div class="col-span-6 sm:col-span-3">
                            <label for="default_album" class="block text-sm font-medium text-gray-700">默认上传相册</label>
                            <x-select id="default_album" name="configs[default_album]" autocomplete="default-album">
                                @if(Auth::user()->albums->isNotEmpty())
                                    <option value="0">未选择</option>
                                    @foreach(Auth::user()->albums as $album)
                                        <option value="{{ $album->id }}" @selected(Auth::user()->configs->get('default_album') == $album->id)>{{ $album->name }}</option>
                                    @endforeach
                                @else
                                    <option value="0">没有可用相册</option>
                                @endif
                            </x-select>
                        </div>

                        <div class="col-span-6">
                            <label for="url" class="block text-sm font-medium text-gray-700">个人主页</label>
                            <x-input type="url" name="url" id="url" autocomplete="url" value="{{ Auth::user()->url }}" placeholder="个人主页地址，http(s)://"/>
                        </div>

                        <div class="col-span-6">
                            <label for="password" class="block text-sm font-medium text-gray-700">密码</label>
                            <x-input type="password" name="password" id="password" placeholder="不修改请留空" autocomplete="new-password" />
                        </div>

                        <div class="col-span-6">
                            <x-fieldset title="是否自动清除预览" faq="设置上传时，文件上传完成以后是否自动清除预览图片">
                                <x-fieldset-radio id="is_auto_clear_preview_yes" name="configs[is_auto_clear_preview]" value="1" :checked="Auth::user()->configs->get('is_auto_clear_preview')">是</x-fieldset-radio>
                                <x-fieldset-radio id="is_auto_clear_preview_no" name="configs[is_auto_clear_preview]" value="0" :checked="! Auth::user()->configs->get('is_auto_clear_preview')">否</x-fieldset-radio>
                            </x-fieldset>
                        </div>

                        <div class="col-span-6">
                            <x-fieldset title="图片粘贴后动作" faq="设置上传页面粘贴图片后的动作">
                                <x-fieldset-radio id="pasted_action_upload" name="configs[pasted_action]" value="{{ \App\Enums\PastedAction::Upload }}" :checked="Auth::user()->configs->get('pasted_action') == \App\Enums\PastedAction::Upload">直接上传</x-fieldset-radio>
                                <x-fieldset-radio id="pasted_action_waiting" name="configs[pasted_action]" value="{{ \App\Enums\PastedAction::Waiting }}" :checked="Auth::user()->configs->get('pasted_action') == \App\Enums\PastedAction::Waiting">等待上传</x-fieldset-radio>
                            </x-fieldset>
                        </div>

                        <div class="col-span-6">
                            <x-fieldset title="图片默认权限" faq="设置上传的图片默认的权限(公开还是私有，公开的图片将会出现在画廊中，你也可以通过图片管理单独设置权限)">
                                <x-fieldset-radio id="default_permission_private" name="configs[default_permission]" value="{{ \App\Enums\ImagePermission::Private }}" :checked="Auth::user()->configs->get('default_permission') == \App\Enums\ImagePermission::Private">私有</x-fieldset-radio>
                                <x-fieldset-radio id="default_permission_public" name="configs[default_permission]" value="{{ \App\Enums\ImagePermission::Public }}" :checked="Auth::user()->configs->get('default_permission') == \App\Enums\ImagePermission::Public">公开</x-fieldset-radio>
                            </x-fieldset>
                        </div>
                    </div>
                    <div class="px-4 py-3 text-right sm:px-6">
                        <x-button>保存设置</x-button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if (session('status'))
        <x-auth-session-status class="mb-4" :status="session('status')" />
    @endif

    @if ($errors->any())
        <x-auth-validation-errors class="mb-4" :errors="$errors" />
    @endif

    @if (is_array(session('two_factor_recovery_codes')))
        <div class="my-6 rounded-md border border-yellow-300 bg-yellow-50 p-4">
            <p class="font-semibold text-yellow-800">请立即保存以下恢复码</p>
            <p class="mt-1 text-sm text-yellow-700">每条恢复码只能使用一次，页面刷新后将不再显示。</p>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach (session('two_factor_recovery_codes') as $recoveryCode)
                    <code class="rounded bg-white px-3 py-2 text-sm text-gray-800">{{ $recoveryCode }}</code>
                @endforeach
            </div>
        </div>
    @endif

    <div class="my-6 md:my-9">
        <p class="mb-3 font-semibold text-lg text-gray-700">两步验证</p>
        <div class="overflow-hidden sm:rounded-md shadow-custom">
            <div class="px-3 py-4 bg-white sm:p-6">
                @if (Auth::user()->hasTwoFactorEnabled())
                    <p class="text-sm text-gray-600">两步验证已启用。登录以及通过 API 创建新 Token 时，都需要提供验证码或恢复码；已签发的 Token 不受影响。</p>

                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <form action="{{ route('settings.two-factor.recovery-codes') }}" method="POST" class="rounded-md border border-gray-200 p-4">
                            @csrf
                            <p class="font-medium text-gray-800">重新生成恢复码</p>
                            <p class="mt-1 text-sm text-gray-500">生成后旧恢复码立即失效。</p>
                            <label class="mt-3 block text-sm font-medium text-gray-700" for="recovery_password">当前密码</label>
                            <x-input id="recovery_password" type="password" name="password" autocomplete="current-password" required />
                            <label class="mt-3 block text-sm font-medium text-gray-700" for="recovery_code">验证码或恢复码</label>
                            <x-input id="recovery_code" type="text" name="code" autocomplete="one-time-code" required />
                            <div class="mt-4"><x-button>重新生成</x-button></div>
                        </form>

                        <form action="{{ route('settings.two-factor.disable') }}" method="POST" class="rounded-md border border-gray-200 p-4" onsubmit="return confirm('确认关闭两步验证？');">
                            @csrf
                            @method('DELETE')
                            <p class="font-medium text-gray-800">关闭两步验证</p>
                            <p class="mt-1 text-sm text-gray-500">关闭后恢复为仅密码验证。</p>
                            <label class="mt-3 block text-sm font-medium text-gray-700" for="disable_password">当前密码</label>
                            <x-input id="disable_password" type="password" name="password" autocomplete="current-password" required />
                            <label class="mt-3 block text-sm font-medium text-gray-700" for="disable_code">验证码或恢复码</label>
                            <x-input id="disable_code" type="text" name="code" autocomplete="one-time-code" required />
                            <div class="mt-4"><x-button>关闭两步验证</x-button></div>
                        </form>
                    </div>
                @elseif (Auth::user()->hasPendingTwoFactorAuthentication())
                    <p class="font-medium text-gray-800">扫码或手动输入密钥</p>
                    <p class="mt-1 text-sm text-gray-500">使用 Google Authenticator、1Password、Bitwarden 等验证器应用扫描二维码。</p>
                    <div class="mt-4 flex flex-col gap-5 md:flex-row md:items-start">
                        <div class="inline-block rounded border border-gray-200 bg-white p-2">
                            {!! $twoFactorQrSvg !!}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-700">手动输入密钥</p>
                            <code class="mt-2 block break-all rounded bg-gray-100 px-3 py-2 text-sm text-gray-800">{{ $twoFactorSecret }}</code>
                            <form action="{{ route('settings.two-factor.confirm') }}" method="POST" class="mt-4">
                                @csrf
                                <label class="block text-sm font-medium text-gray-700" for="confirm_code">六位验证码</label>
                                <x-input id="confirm_code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus />
                                <div class="mt-4 flex items-center gap-3">
                                    <x-button>确认启用</x-button>
                                </div>
                            </form>
                            <form action="{{ route('settings.two-factor.cancel') }}" method="POST" class="mt-3">
                                @csrf
                                <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-700">取消配置</button>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-600">两步验证默认关闭。启用后，登录与创建新 API Token 时需要额外提供验证器验证码。</p>
                    <form action="{{ route('settings.two-factor.enable') }}" method="POST" class="mt-4">
                        @csrf
                        <x-button>启用两步验证</x-button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $('#settings-form').submit(function (e) {
                e.preventDefault();
                axios.put(this.action, $(this).serialize()).then(response => {
                    toastr[response.data.status ? 'success' : 'warning'](response.data.message);
                });
            });
        </script>
    @endpush

</x-app-layout>
