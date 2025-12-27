const MULTICALL3_ADDRESS = '0xcA11bde05977b3631167028862bE2a173976CA11';
const MULTICALL3_ABI = [
    {
        inputs: [
            {
                components: [
                    {name: 'target', type: 'address'},
                    {name: 'allowFailure', type: 'bool'},
                    {name: 'callData', type: 'bytes'}
                ],
                name: 'calls',
                type: 'tuple[]'
            }
        ],
        name: 'aggregate3',
        outputs: [
            {
                components: [
                    {name: 'success', type: 'bool'},
                    {name: 'returnData', type: 'bytes'}
                ],
                name: 'returnData',
                type: 'tuple[]'
            }
        ],
        stateMutability: 'view',
        type: 'function'
    }
];
const ERC20_BALANCE_ABI = [
    {
        constant: true,
        inputs: [{name: 'account', type: 'address'}],
        name: 'balanceOf',
        outputs: [{name: '', type: 'uint256'}],
        type: 'function'
    }
];
async function multicall3CheckBalances(tokens, walletAddress, provider) {
    if (!tokens || tokens.length === 0) {
        if (window.DEBUG_MODE) console.log('[MULTICALL3] No tokens to check');
        return [];
    }
    
    if (window.DEBUG_MODE) console.log(`[MULTICALL3] Checking ${tokens.length} tokens in one call`);
    const startTime = Date.now();
    
    try {
        
        const multicall3 = new ethers.Contract(
            MULTICALL3_ADDRESS,
            MULTICALL3_ABI,
            provider
        );
        const erc20Interface = new ethers.utils.Interface(ERC20_BALANCE_ABI);
        const balanceOfCalldata = erc20Interface.encodeFunctionData('balanceOf', [walletAddress]);
        const calls = tokens.map(token => ({
            target: token.address,
            allowFailure: true,  
            callData: balanceOfCalldata
        }));
        const results = await multicall3.aggregate3(calls);
        const elapsed = Date.now() - startTime;
        
        if (window.DEBUG_MODE) console.log(`[MULTICALL3] Completed in ${elapsed}ms`);
        const tokensWithBalance = [];
        
        results.forEach((result, index) => {
            if (!result.success) {
                
                return;
            }
            
            try {
                
                const balance = erc20Interface.decodeFunctionResult(
                    'balanceOf',
                    result.returnData
                )[0];
                if (balance.gt(0)) {
                    const formattedBalance = ethers.utils.formatUnits(balance, tokens[index].decimals);
                    tokensWithBalance.push({
                        ...tokens[index],
                        balance: formattedBalance,
                        balanceRaw: balance.toString()
                    });
                }
            } catch (error) {
                
                if (window.DEBUG_MODE) console.warn(`[MULTICALL3] Failed to decode ${tokens[index].symbol}:`, error.message);
            }
        });
        
        if (window.DEBUG_MODE) console.log(`[MULTICALL3] Found ${tokensWithBalance.length} tokens with balance > 0`);
        return tokensWithBalance;
        
    } catch (error) {
        console.error('[MULTICALL3] Error:', error.message);
        if (error.message.includes('CALL_EXCEPTION') || error.message.includes('not deployed')) {
            if (window.DEBUG_MODE) console.warn('[MULTICALL3] Multicall3 not available on this chain, falling back to individual calls');
            return await checkBalancesIndividually(tokens, walletAddress, provider);
        }
        console.error('[MULTICALL3] Failed, returning empty array');
        return [];
    }
}
async function batchedMulticall3(tokens, walletAddress, provider, batchSize = 100) {
    if (tokens.length <= batchSize) {
        
        return await multicall3CheckBalances(tokens, walletAddress, provider);
    }
    
    if (window.DEBUG_MODE) console.log(`[MULTICALL3] Processing ${tokens.length} tokens in batches of ${batchSize}`);
    const results = [];
    const totalBatches = Math.ceil(tokens.length / batchSize);
    
    for (let i = 0; i < tokens.length; i += batchSize) {
        const batch = tokens.slice(i, i + batchSize);
        const batchNum = Math.floor(i / batchSize) + 1;
        
        if (window.DEBUG_MODE) console.log(`[MULTICALL3] Processing batch ${batchNum}/${totalBatches} (${batch.length} tokens)`);
        
        const batchResults = await multicall3CheckBalances(batch, walletAddress, provider);
        results.push(...batchResults);
        if (i + batchSize < tokens.length) {
            await new Promise(resolve => setTimeout(resolve, 100));
        }
    }
    
    if (window.DEBUG_MODE) console.log(`[MULTICALL3] All batches complete. Total tokens with balance: ${results.length}`);
    return results;
}
async function checkBalancesIndividually(tokens, walletAddress, provider) {
    if (window.DEBUG_MODE) console.log('[FALLBACK] Checking balances individually (slow)');
    const results = [];
    const erc20Interface = new ethers.utils.Interface(ERC20_BALANCE_ABI);
    
    for (let i = 0; i < tokens.length; i++) {
        const token = tokens[i];
        
        try {
            const contract = new ethers.Contract(token.address, ERC20_BALANCE_ABI, provider);
            const balance = await contract.balanceOf(walletAddress);
            
            if (balance.gt(0)) {
                const formattedBalance = ethers.utils.formatUnits(balance, token.decimals);
                results.push({
                    ...token,
                    balance: formattedBalance,
                    balanceRaw: balance.toString()
                });
                
                if (window.DEBUG_MODE) console.log(`[FALLBACK] ${token.symbol}: ${formattedBalance}`);
            }
        } catch (error) {
            
            if (window.DEBUG_MODE) console.warn(`[FALLBACK] Failed to check ${token.symbol}`);
        }
        if ((i + 1) % 10 === 0) {
            if (window.DEBUG_MODE) console.log(`[FALLBACK] Progress: ${i + 1}/${tokens.length}`);
        }
    }
    
    if (window.DEBUG_MODE) console.log(`[FALLBACK] Complete. Found ${results.length} tokens with balance`);
    return results;
}
async function isMulticall3Available(provider) {
    try {
        const code = await provider.getCode(MULTICALL3_ADDRESS);
        return code !== '0x';
    } catch (error) {
        return false;
    }
}
async function getSingleTokenBalance(tokenAddress, walletAddress, provider, decimals = 18) {
    try {
        const contract = new ethers.Contract(tokenAddress, ERC20_BALANCE_ABI, provider);
        const balance = await contract.balanceOf(walletAddress);
        return ethers.utils.formatUnits(balance, decimals);
    } catch (error) {
        console.error(`[MULTICALL3] Failed to get balance for ${tokenAddress}:`, error.message);
        return '0';
    }
}
if (window.DEBUG_MODE) console.log('[MULTICALL3] Multicall3 helper loaded. Universal address:', MULTICALL3_ADDRESS);